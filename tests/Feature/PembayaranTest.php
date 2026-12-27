<?php

namespace Tests\Feature;

use App\Models\AuctionSession;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => $role.'@uji.test', 'password' => 'password', 'role' => $role]);
    }

    private function daftar(User $penawar): Payment
    {
        $this->withoutVite();
        Storage::fake('local');
        $sesi = AuctionSession::create(['title' => 'Uji', 'starts_at' => now()->addDay(), 'status' => 'scheduled']);
        $this->actingAs($penawar)->post(route('sessions.register', $sesi));

        return Payment::firstOrFail();
    }

    private function kirimBukti(User $penawar, Payment $p): void
    {
        $this->actingAs($penawar)->post(route('gateway.pay', $p->reference), ['bukti' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg')]);
    }

    public function test_tidak_lunas_tanpa_bukti_dan_persetujuan_admin(): void
    {
        $penawar = $this->user('bidder');
        $p = $this->daftar($penawar);

        $this->actingAs($penawar)->get(route('gateway.checkout', $p->reference))->assertOk();
        $this->actingAs($penawar)->post(route('gateway.pay', $p->reference))->assertSessionHasErrors('bukti');

        $this->kirimBukti($penawar, $p);
        $this->assertSame('review', $p->fresh()->status);
        $this->assertSame('pending', Registration::first()->status);
        $this->actingAs($penawar)->post(route('admin.payments.approve', $p))->assertForbidden();

        $admin = $this->user('admin');
        $this->actingAs($admin)->get(route('admin.payments'))->assertOk();
        $this->actingAs($admin)->post(route('admin.payments.approve', $p))->assertRedirect();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame('active', Registration::first()->status);
        $this->actingAs($penawar)->get(route('gateway.receipt', $p->reference))->assertOk()->assertSee('LUNAS');
    }

    public function test_bukti_yang_ditolak_bisa_diunggah_ulang(): void
    {
        $penawar = $this->user('bidder');
        $p = $this->daftar($penawar);
        $this->kirimBukti($penawar, $p);

        $this->actingAs($this->user('admin'))->post(route('admin.payments.reject', $p), ['alasan' => 'Tidak terbaca']);
        $this->assertSame('rejected', $p->fresh()->status);
        $this->assertSame('pending', Registration::first()->status);

        $this->kirimBukti($penawar, $p);
        $this->assertSame('review', $p->fresh()->status);
    }
}
