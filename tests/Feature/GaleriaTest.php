<?php

namespace Tests\Feature;

use App\Exceptions\BidRejected;
use App\Models\Artwork;
use App\Models\AuctionSession;
use App\Models\Lot;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Services\BiddingService;
use App\Services\LotCloser;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GaleriaTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role = 'bidder'): User
    {
        return User::create([
            'name' => 'User '.(++$this->seq), 'email' => "u{$this->seq}@t.test", 'password' => 'password', 'role' => $role,
        ]);
    }

    /** Lot terbuka dengan harga awal 1 jt, cadangan 2 jt, tutup 30 menit lagi. */
    private function lot(int $minutes = 30): Lot
    {
        $artist = $this->user('artist');
        $art = Artwork::create([
            'artist_id' => $artist->id, 'title' => 'Uji', 'medium' => 'Lukisan', 'year' => 2026,
            'starting_price' => 1_000_000, 'reserve_price' => 2_000_000, 'status' => 'in_lot',
        ]);
        $session = AuctionSession::create(['title' => 'S', 'starts_at' => now()->subHour(), 'status' => 'live']);

        return Lot::create([
            'auction_session_id' => $session->id, 'artwork_id' => $art->id, 'lot_number' => 1,
            'starting_price' => 1_000_000, 'reserve_price' => 2_000_000, 'current_price' => 0,
            'opens_at' => now()->subMinutes(5), 'closes_at' => now()->addMinutes($minutes), 'status' => 'open',
        ]);
    }

    private function bidder(Lot $lot): User
    {
        $u = $this->user();
        Registration::create([
            'auction_session_id' => $lot->auction_session_id, 'user_id' => $u->id, 'deposit_amount' => 1_000_000,
            'status' => 'active', 'paddle_number' => Registration::where('auction_session_id', $lot->auction_session_id)->count() + 1,
        ]);

        return $u;
    }

    public function test_first_bid_must_meet_starting_price_and_later_bids_the_increment(): void
    {
        $lot = $this->lot();
        $a = $this->bidder($lot);
        $b = $this->bidder($lot);
        $svc = app(BiddingService::class);

        try {
            $svc->placeBid($lot, $a, 900_000);
            $this->fail('Tawaran di bawah harga awal harus ditolak.');
        } catch (BidRejected) {
        }

        $svc->placeBid($lot, $a, 1_000_000);
        $this->expectException(BidRejected::class);
        $svc->placeBid($lot, $b, 1_100_000); // kelipatan minimum 250.000
    }

    public function test_leader_cannot_outbid_self_and_unregistered_or_artist_are_rejected(): void
    {
        $lot = $this->lot();
        $a = $this->bidder($lot);
        $svc = app(BiddingService::class);
        $svc->placeBid($lot, $a, 1_000_000);

        $this->assertRejected(fn () => $svc->placeBid($lot, $a, 1_500_000));
        $this->assertRejected(fn () => $svc->placeBid($lot, $this->user(), 2_000_000));
        $this->assertRejected(fn () => $svc->placeBid($lot, $lot->artwork->artist, 2_000_000));
    }

    private function assertRejected(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Seharusnya ditolak.');
        } catch (BidRejected) {
            $this->assertTrue(true);
        }
    }

    public function test_anti_sniping_extends_closing_time_only_inside_window(): void
    {
        $svc = app(BiddingService::class);

        $far = $this->lot(30);
        $svc->placeBid($far, $this->bidder($far), 1_000_000);
        $this->assertSame(0, $far->fresh()->extended_count);

        $near = $this->lot(1); // 60 detik tersisa, di dalam jendela 120 detik
        $before = $near->closes_at->copy();
        $svc->placeBid($near, $this->bidder($near), 1_000_000);
        $near->refresh();
        $this->assertSame(1, $near->extended_count);
        $this->assertEquals($before->addSeconds(120)->timestamp, $near->closes_at->timestamp);
    }

    public function test_auto_bid_defends_up_to_its_maximum(): void
    {
        $lot = $this->lot();
        $a = $this->bidder($lot);
        $b = $this->bidder($lot);
        $svc = app(BiddingService::class);

        $svc->placeBid($lot, $a, 1_000_000);
        $svc->setAutoBid($lot, $b, 3_000_000);
        $lot->refresh();
        $this->assertSame($b->id, $lot->highest_bidder_id);

        // A menawar manual 2 jt, B (auto) langsung membalas.
        $svc->placeBid($lot, $a, 2_000_000);
        $lot->refresh();
        $this->assertSame($b->id, $lot->highest_bidder_id);
        $this->assertSame(2_250_000, $lot->current_price);

        // A melampaui batas auto-bid B.
        $svc->placeBid($lot, $a, 3_250_000);
        $this->assertSame($a->id, $lot->fresh()->highest_bidder_id);
    }

    public function test_two_auto_bids_resolve_in_one_step(): void
    {
        $lot = $this->lot();
        $a = $this->bidder($lot);
        $b = $this->bidder($lot);
        $svc = app(BiddingService::class);

        $svc->setAutoBid($lot, $a, 4_000_000);
        $svc->setAutoBid($lot, $b, 6_000_000);
        $lot->refresh();

        $this->assertSame($b->id, $lot->highest_bidder_id);
        $this->assertSame(4_250_000, $lot->current_price); // batas A + 1 kelipatan
    }

    public function test_lot_below_reserve_is_unsold_and_above_reserve_creates_order_with_exact_split(): void
    {
        $svc = app(BiddingService::class);
        $closer = app(LotCloser::class);

        $unsold = $this->lot();
        $svc->placeBid($unsold, $this->bidder($unsold), 1_500_000);
        $unsold->update(['closes_at' => now()->subSecond()]);
        $this->assertTrue($closer->close($unsold->id));
        $this->assertSame('unsold', $unsold->fresh()->status);
        $this->assertNull($unsold->fresh()->order);

        $sold = $this->lot();
        $winner = $this->bidder($sold);
        $svc->placeBid($sold, $winner, 2_333_333);
        $sold->update(['closes_at' => now()->subSecond()]);
        $this->assertTrue($closer->close($sold->id));
        $this->assertFalse($closer->close($sold->id), 'Penutupan harus idempoten.');

        $order = $sold->fresh()->order;
        $this->assertSame($winner->id, $order->user_id);
        $this->assertSame(2_333_333, $order->artist_share + $order->gallery_share + $order->platform_share);
        $this->assertSame(1_633_333, $order->artist_share); // 70%, dibulatkan ke bawah
        $this->assertSame(1_000_000, $order->deposit_credit);
        $this->assertSame(1_333_333, $order->amount_due);
    }

    public function test_split_always_sums_to_the_hammer_price(): void
    {
        foreach ([1, 99, 1_234_567, 9_999_999] as $price) {
            $this->assertSame($price, array_sum(app(OrderService::class)->split($price)));
        }
    }

    public function test_webhook_rejects_bad_signature_and_processes_valid_one_only_once(): void
    {
        $lot = $this->lot();
        $user = $this->user();
        $reg = Registration::create(['auction_session_id' => $lot->auction_session_id, 'user_id' => $user->id, 'deposit_amount' => 1_000_000, 'status' => 'pending']);
        $gateway = app(PaymentGateway::class);
        $payment = $gateway->createPayment($user, 'deposit', $reg->id, 1_000_000);
        $body = json_encode(['reference' => $payment->reference, 'status' => 'paid', 'amount' => 1_000_000]);

        $this->postJson('/webhook/payment', json_decode($body, true), ['X-Signature' => 'palsu'])->assertStatus(401);
        $this->assertSame('pending', $payment->fresh()->status);

        $this->call('POST', '/webhook/payment', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => $gateway->sign($body)], $body)
            ->assertOk()->assertJson(['result' => 'ok']);
        $this->assertSame('active', $reg->fresh()->status);
        $this->assertSame(1, $reg->fresh()->paddle_number);

        $this->call('POST', '/webhook/payment', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => $gateway->sign($body)], $body)
            ->assertJson(['result' => 'duplicate']);
        $this->assertSame(1, Registration::where('user_id', $user->id)->first()->paddle_number);
    }

    public function test_webhook_with_wrong_amount_marks_payment_failed(): void
    {
        $user = $this->user();
        $gateway = app(PaymentGateway::class);
        $payment = $gateway->createPayment($user, 'deposit', 1, 1_000_000);
        $body = json_encode(['reference' => $payment->reference, 'status' => 'paid', 'amount' => 1]);

        $this->assertSame('failed', $gateway->handleWebhook($body, $gateway->sign($body)));
        $this->assertSame('failed', Payment::first()->status);
    }

    public function test_paying_an_order_issues_a_certificate_that_can_be_verified_publicly(): void
    {
        $svc = app(BiddingService::class);
        $lot = $this->lot();
        $winner = $this->bidder($lot);
        $svc->placeBid($lot, $winner, 2_000_000);
        $lot->update(['closes_at' => now()->subSecond()]);
        app(LotCloser::class)->close($lot->id);

        $order = Order::first();
        $gateway = app(PaymentGateway::class);
        $payment = $gateway->createPayment($winner, 'order', $order->id, $order->amount_due);
        $body = json_encode(['reference' => $payment->reference, 'status' => 'paid', 'amount' => $order->amount_due]);
        $gateway->handleWebhook($body, $gateway->sign($body));

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->get('/verifikasi/'.$order->certificate->code)->assertOk()->assertSee('Sertifikat sah');
        $this->get('/verifikasi/TIDAKADA')->assertOk()->assertSee('tidak dikenali');
    }

    public function test_role_guards(): void
    {
        $this->get('/kurator')->assertRedirect('/masuk');
        $this->actingAs($this->user('bidder'))->get('/kurator')->assertForbidden();
        $this->actingAs($this->user('artist'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('curator'))->get('/kurator')->assertOk();
        $this->actingAs($this->user('admin'))->get('/admin')->assertOk();
    }

    public function test_public_cannot_self_register_as_admin(): void
    {
        $this->post('/daftar', [
            'name' => 'X', 'email' => 'x@t.test', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'admin',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'x@t.test']);
    }

    public function test_lot_state_endpoint_does_not_expose_bidder_identity(): void
    {
        $lot = $this->lot();
        $a = $this->bidder($lot);
        app(BiddingService::class)->placeBid($lot, $a, 1_000_000);

        $json = $this->getJson("/lot/{$lot->id}/state")->assertOk()->json();
        $this->assertSame(1, $json['leading_paddle']);
        $this->assertStringNotContainsString($a->email, json_encode($json));
        $this->assertStringNotContainsString($a->name, json_encode($json));
    }

    public function test_demo_board_logs_in_listed_accounts_even_on_an_empty_database(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Akun demo')->assertSee('admin@galeria.test');

        $this->post('/masuk-demo', ['email' => 'admin@galeria.test'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'admin@galeria.test', 'role' => 'admin']);
    }

    public function test_demo_login_rejects_unlisted_emails_and_can_be_switched_off(): void
    {
        $this->post('/masuk-demo', ['email' => 'siapa-saja@galeria.test'])->assertNotFound();
        $this->assertGuest();

        config(['galeria.demo_login' => false]);
        $this->post('/masuk-demo', ['email' => 'admin@galeria.test'])->assertNotFound();
        $this->get('/masuk')->assertDontSee('Akun demo');
    }
}
