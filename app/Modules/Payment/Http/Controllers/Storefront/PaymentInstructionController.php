<?php

namespace App\Modules\Payment\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Domain\Order;
use App\Modules\Payment\Actions\CreatePaymentCharge;
use App\Modules\Payment\Domain\Payment;
use App\Support\JakartaTime;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PaymentInstructionController extends Controller
{
    public function show(Request $request, Order $order, PaymentOrderLookup $orders): Response
    {
        $this->authorizeOrderAccess($request, $order);

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->latest('id')
            ->first();

        return Inertia::render('payments/show', [
            'create_url' => $orders->find($order->id)?->canStartOnlinePayment() === true
                ? $this->paymentUrl($request, $order, 'orders.payment.store') : null,
            'order' => [
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'payment_method' => $order->payment_method->value,
                'total' => $order->total,
                'expires_at' => $order->expires_at?->toIso8601String(),
                'expires_at_display' => JakartaTime::format($order->expires_at),
                // Order tamu dibuka lewat signed URL konfirmasi; hanya pemilik akun yang diberi tautan detail.
                'detail_url' => $order->isOwnedBy($request->user()?->id) ? route('orders.show', $order) : null,
            ],
            'payment' => $payment !== null ? [
                'id' => $payment->id,
                'provider' => $payment->provider,
                'method' => $payment->method,
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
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

        try {
            $payment = $createPaymentCharge->handle(
                order: $order,
                actorId: $user?->id,
                actorRole: $user !== null ? $user->role->value : 'guest',
                ipAddress: $request->ip(),
            );
        } catch (DomainException $e) {
            abort(409, $e->getMessage());
        }

        $message = $payment->failure_reason !== null
            ? 'Gagal membuat instruksi pembayaran. Silakan coba lagi.'
            : 'Instruksi pembayaran berhasil dibuat.';

        return redirect()->to($this->paymentUrl($request, $order, 'orders.payment.show'))
            ->with($payment->failure_reason !== null ? 'error' : 'status', $message);
    }

    /**
     * Browser redirect dari halaman provider TIDAK pernah menetapkan status paid (AC-6.1, BRULE-05, SEC-06).
     */
    public function returnFromGateway(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        return redirect()->to($this->paymentUrl($request, $order, 'orders.payment.show'))
            ->with('status', 'Pembayaran sedang diverifikasi oleh sistem. Status akan diperbarui otomatis setelah konfirmasi provider.');
    }

    private function paymentUrl(Request $request, Order $order, string $route): string
    {
        if ($order->isOwnedBy($request->user()?->id)) {
            return route($route, $order);
        }

        $authorizedUntil = (int) $request->query('expires');
        $expires = $order->expires_at?->getTimestamp() ?? now()->addHour()->getTimestamp();

        return url()->temporarySignedRoute(
            $route,
            CarbonImmutable::createFromTimestamp(min($authorizedUntil, $expires)),
            ['order' => $order],
        );
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $userId = $request->user()?->id;

        if ($order->isOwnedBy($userId) || ($order->customer_id === null && $request->hasValidSignature() && $request->filled('expires'))) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke instruksi pembayaran order ini.');
    }
}
