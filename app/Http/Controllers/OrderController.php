<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Order;
use App\Services\PaymentGateway;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class OrderController extends Controller
{
    public function index()
    {
        $orders = auth()->user()->orders()->with('lot.artwork.artist', 'certificate')->latest()->get();

        return view('orders.index', ['orders' => $orders]);
    }

    public function show(Order $order)
    {
        $this->authorizeOwner($order);
        $order->load('lot.artwork.artist', 'certificate');

        return view('orders.show', ['order' => $order]);
    }

    public function pay(Order $order, PaymentGateway $gateway)
    {
        $this->authorizeOwner($order);
        abort_unless($order->status === 'pending', 409, 'Pesanan ini tidak dapat dibayar.');

        // Deposit sudah menutup seluruh harga: tidak perlu tagihan baru, langsung tandai lunas lewat jalur resmi.
        $payment = $gateway->createPayment(auth()->user(), 'order', $order->id, $order->amount_due);

        return redirect()->route('gateway.checkout', $payment->reference);
    }

    public function certificate(Order $order)
    {
        $this->authorizeOwner($order);
        abort_unless($order->certificate, 404);

        return view('orders.certificate', $this->certificateData($order->certificate));
    }

    /** Halaman publik: siapa pun dapat memindai QR untuk memeriksa keaslian. */
    public function verify(string $code)
    {
        $certificate = Certificate::where('code', strtoupper($code))->first();

        return view('orders.verify', [
            'certificate' => $certificate,
            'order' => $certificate?->order()->with('lot.artwork.artist')->first(),
        ]);
    }

    private function certificateData(Certificate $certificate): array
    {
        $order = $certificate->order()->with('lot.artwork.artist', 'buyer')->first();
        $url = route('certificate.verify', $certificate->code);
        $writer = new Writer(new ImageRenderer(new RendererStyle(180, 1), new SvgImageBackEnd()));

        return ['certificate' => $certificate, 'order' => $order, 'qr' => $writer->writeString($url), 'url' => $url];
    }

    private function authorizeOwner(Order $order): void
    {
        abort_unless($order->user_id === auth()->id() || auth()->user()->hasRole('admin'), 403);
    }
}
