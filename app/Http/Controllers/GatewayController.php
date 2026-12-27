<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Services\PaymentGateway;
use Illuminate\Http\Request;

class GatewayController extends Controller
{
    /** Halaman bayar: rekening tujuan, unggah bukti, dan status. */
    public function checkout(string $reference)
    {
        $payment = Payment::where('reference', $reference)->where('user_id', auth()->id())->firstOrFail();

        return view('pages.checkout', ['payment' => $payment]);
    }

    /** Pembeli mengunggah bukti transfer. Belum lunas sampai Admin menerimanya. */
    public function pay(Request $request, string $reference, PaymentGateway $gateway)
    {
        $payment = Payment::where('reference', $reference)->where('user_id', auth()->id())->firstOrFail();
        abort_unless(in_array($payment->status, ['pending', 'rejected'], true), 409, 'Tagihan ini sedang diperiksa atau sudah lunas.');

        // Deposit sudah menutup seluruh harga: tidak ada yang perlu ditransfer.
        if ($payment->amount === 0) {
            $body = json_encode(['reference' => $payment->reference, 'status' => 'paid', 'amount' => 0]);
            $gateway->handleWebhook($body, $gateway->sign($body));

            return redirect()->route('gateway.checkout', $reference);
        }

        $request->validate(
            ['bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            [
                'bukti.required' => 'Unggah dulu foto bukti transfer.',
                'bukti.mimes' => 'Bukti harus berupa foto JPG, PNG, atau WEBP.',
                'bukti.max' => 'Ukuran foto maksimal 2 MB.',
            ]
        );

        $path = $request->file('bukti')->store('bukti', 'local');
        $payment->update(['status' => 'review', 'payload' => ['bukti' => $path, 'dikirim' => now()->toDateTimeString()]]);
        AuditLog::record('payment.proof_uploaded', $payment);

        return redirect()->route('gateway.checkout', $reference)->with('status', 'Bukti terkirim. Menunggu verifikasi Admin.');
    }

    /** Struk: hanya ada setelah Admin menerima, untuk pemilik pembayaran atau Admin. */
    public function receipt(string $reference)
    {
        $payment = Payment::where('reference', $reference)->where('status', 'paid')->firstOrFail();
        abort_unless($payment->user_id === auth()->id() || auth()->user()->hasRole('admin'), 403);

        return view('pages.struk', ['payment' => $payment, 'buyer' => \App\Models\User::find($payment->user_id)]);
    }

    /** Endpoint webhook untuk gateway sungguhan. Tanpa tanda tangan yang sah, ditolak. */
    public function webhook(Request $request, PaymentGateway $gateway)
    {
        $result = $gateway->handleWebhook($request->getContent(), $request->header('X-Signature'));

        return response()->json(['result' => $result], $result === 'invalid' ? 401 : 200);
    }
}
