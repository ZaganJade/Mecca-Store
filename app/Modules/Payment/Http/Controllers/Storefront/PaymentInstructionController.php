<?php

namespace App\Modules\Payment\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Order\Domain\Order;
use App\Modules\Payment\Actions\CreatePaymentCharge;
use App\Modules\Payment\Domain\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PaymentInstructionController extends Controller
{
    public function show(Request $request, Order $order): Response
    {
        $this->authorizeOrderAccess($request, $order);

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->latest('id')
            ->first();

        return Inertia::render('payments/show', [
            'order' => [
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'payment_method' => $order->payment_method->value,
                'total' => $order->total,
                'expires_at' => $order->expires_at?->toIso8601String(),
            ],
            'payment' => $payment !== null ? [
                'id' => $payment->id,
                'provider' => $payment->provider,
                'method' => $payment->method,
                'status' => $payment->status->value,
                'amount' => $payment->amount,
                'provider_ref' => $payment->provider_ref,
                'payment_url' => $payment->payment_url,
                'instructions' => $payment->instructions,
                'expires_at' => $payment->expires_at?->toIso8601String(),
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'failure_reason' => $payment->failure_reason,
            ] : null,
        ]);
    }

    public function store(Request $request, Order $order, CreatePaymentCharge $createPaymentCharge): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        $user = $request->user();

        $payment = $createPaymentCharge->handle(
            order: $order,
            actorId: $user?->id,
            actorRole: $user !== null ? $user->role->value : 'guest',
            ipAddress: $request->ip(),
        );

        $message = $payment->failure_reason !== null
            ? 'Gagal membuat instruksi pembayaran. Silakan coba lagi.'
            : 'Instruksi pembayaran berhasil dibuat.';

        return redirect()
            ->route('orders.payment.show', ['order' => $order->order_number])
            ->with($payment->failure_reason !== null ? 'error' : 'status', $message);
    }

    /**
     * Browser redirect dari halaman provider TIDAK pernah menetapkan status paid (AC-6.1, BRULE-05, SEC-06).
     */
    public function returnFromGateway(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        return redirect()
            ->route('orders.payment.show', ['order' => $order->order_number])
            ->with('status', 'Pembayaran sedang diverifikasi oleh sistem. Status akan diperbarui otomatis setelah konfirmasi provider.');
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $userId = $request->user()?->id;

        if ($order->isOwnedBy($userId) || $request->hasValidSignature()) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke instruksi pembayaran order ini.');
    }
}
