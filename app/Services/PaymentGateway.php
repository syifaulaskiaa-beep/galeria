<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Payment gateway versi uji coba. Alur dan keamanannya sama dengan gateway sungguhan:
 * pembayaran dibuat -> pengguna diarahkan ke halaman bayar -> gateway mengirim webhook
 * bertanda tangan HMAC-SHA256 -> sistem memverifikasi tanda tangan dan memproses sekali saja.
 * Untuk produksi, ganti createPayment() dan halaman checkout dengan SDK Midtrans/Xendit.
 */
class PaymentGateway
{
    public function createPayment(User $user, string $type, int $payableId, int $amount): Payment
    {
        // Pakai lagi tagihan yang belum lunas supaya tidak dobel.
        $lama = Payment::where(['user_id' => $user->id, 'type' => $type, 'payable_id' => $payableId, 'amount' => $amount])
            ->whereIn('status', ['pending', 'review', 'rejected'])->latest('id')->first();
        if ($lama) {
            return $lama;
        }

        return Payment::create([
            'reference' => 'GAL-'.Str::upper(Str::random(14)),
            'user_id' => $user->id,
            'type' => $type,
            'payable_id' => $payableId,
            'amount' => $amount,
            'status' => 'pending',
        ]);
    }

    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, (string) config('galeria.gateway_secret'));
    }

    public function verify(string $rawBody, ?string $signature): bool
    {
        return $signature !== null && hash_equals($this->sign($rawBody), $signature);
    }

    /** Proses notifikasi gateway. Idempoten: notifikasi ganda tidak memproses ulang. */
    public function handleWebhook(string $rawBody, ?string $signature): string
    {
        if (! $this->verify($rawBody, $signature)) {
            AuditLog::record('webhook.rejected', null, ['reason' => 'bad signature'], null);

            return 'invalid';
        }

        $data = json_decode($rawBody, true) ?: [];

        return DB::transaction(function () use ($data) {
            $payment = Payment::where('reference', $data['reference'] ?? '')->lockForUpdate()->first();

            if (! $payment) {
                return 'unknown';
            }

            if ($payment->status === 'paid') {
                return 'duplicate';
            }

            if (($data['status'] ?? '') !== 'paid' || (int) ($data['amount'] ?? -1) !== $payment->amount) {
                $payment->update(['status' => 'failed', 'payload' => $data]);

                return 'failed';
            }

            $payment->update(['status' => 'paid', 'paid_at' => now(), 'payload' => $data]);

            if ($payment->type === 'deposit') {
                $this->activateRegistration(Registration::findOrFail($payment->payable_id));
            } else {
                app(OrderService::class)->markPaid(Order::findOrFail($payment->payable_id));
            }

            AuditLog::record('payment.paid', $payment, ['type' => $payment->type], $payment->user_id);

            return 'ok';
        });
    }

    private function activateRegistration(Registration $registration): void
    {
        // Kunci semua pendaftaran sesi agar nomor paddle berurutan dan tidak ganda.
        $max = Registration::where('auction_session_id', $registration->auction_session_id)->lockForUpdate()->max('paddle_number');
        $registration->update(['status' => 'active', 'paddle_number' => ($max ?? 0) + 1]);
    }
}
