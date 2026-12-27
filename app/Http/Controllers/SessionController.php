<?php

namespace App\Http\Controllers;

use App\Models\AuctionSession;
use App\Models\AuditLog;
use App\Models\Registration;
use App\Services\PaymentGateway;

class SessionController extends Controller
{
    public function show(AuctionSession $session)
    {
        abort_unless($session->isPublic(), 404);
        $session->load('lots.artwork.artist');

        $registration = auth()->check()
            ? Registration::where('auction_session_id', $session->id)->where('user_id', auth()->id())->first()
            : null;

        return view('pages.session', ['session' => $session, 'registration' => $registration, 'deposit' => config('galeria.deposit')]);
    }

    /** Pendaftaran peserta: buat tagihan deposit, lalu arahkan ke halaman bayar gateway. */
    public function register(AuctionSession $session, PaymentGateway $gateway)
    {
        abort_unless(in_array($session->status, ['scheduled', 'live'], true), 404);
        $user = auth()->user();

        abort_if($user->role === 'curator', 403, 'Kurator tidak dapat menjadi peserta lelang.');

        $registration = Registration::firstOrCreate(
            ['auction_session_id' => $session->id, 'user_id' => $user->id],
            ['deposit_amount' => config('galeria.deposit'), 'status' => 'pending']
        );

        if ($registration->status === 'active') {
            return redirect()->route('sessions.show', $session)->with('status', 'Anda sudah terdaftar. Nomor paddle: '.$registration->paddle_number);
        }

        $payment = $gateway->createPayment($user, 'deposit', $registration->id, $registration->deposit_amount);
        AuditLog::record('registration.created', $registration, ['payment' => $payment->reference]);

        return redirect()->route('gateway.checkout', $payment->reference);
    }
}
