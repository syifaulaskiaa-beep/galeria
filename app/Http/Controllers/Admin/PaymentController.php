<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Services\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::whereIn('status', ['review', 'paid', 'rejected'])
            ->orderByRaw("case when status = 'review' then 0 else 1 end")->latest('updated_at')->paginate(20);

        return view('admin.payments', ['payments' => $payments, 'users' => User::whereIn('id', $payments->pluck('user_id'))->pluck('name', 'id')]);
    }

    public function proof(Payment $payment)
    {
        $path = $payment->payload['bukti'] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function approve(Payment $payment, PaymentGateway $gateway)
    {
        abort_unless($payment->status === 'review', 409, 'Pembayaran ini tidak menunggu verifikasi.');

        if ($payment->type === 'order') {
            abort_unless(Order::findOrFail($payment->payable_id)->status === 'pending', 409, 'Pesanan sudah tidak bisa dibayar.');
        } else {
            abort_if(Registration::findOrFail($payment->payable_id)->session->status === 'closed', 409, 'Sesi sudah ditutup. Tolak pembayaran ini.');
        }

        $bukti = $payment->payload;
        $body = json_encode(['reference' => $payment->reference, 'status' => 'paid', 'amount' => $payment->amount] + $bukti);
        $gateway->handleWebhook($body, $gateway->sign($body));
        AuditLog::record('payment.approved', $payment);

        return back()->with('status', 'Pembayaran diterima.');
    }

    public function reject(Request $request, Payment $payment)
    {
        abort_unless($payment->status === 'review', 409, 'Pembayaran ini tidak menunggu verifikasi.');
        $data = $request->validate(['alasan' => ['required', 'string', 'max:200']]);

        $payment->update(['status' => 'rejected', 'payload' => ($payment->payload ?? []) + ['alasan' => $data['alasan']]]);
        AuditLog::record('payment.rejected', $payment);

        return back()->with('status', 'Pembayaran ditolak.');
    }
}
