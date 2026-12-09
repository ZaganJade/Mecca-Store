<?php

namespace App\Modules\Payment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Payment\Actions\ResolveReconciliationItem;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentEvent;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Payment\Http\Resources\PaymentEventResource;
use App\Modules\Payment\Http\Resources\PaymentResource;
use App\Modules\Payment\Http\Resources\ReconciliationItemResource;
use BackedEnum;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Halaman admin payment, event, dan rekonsiliasi (AC-6.5, AC-6.8). */
final class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $status = PaymentStatus::tryFrom($request->string('status')->toString());

        $payments = Payment::query()
            ->with('order:id,order_number')
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Payment $payment): array => (new PaymentResource($payment))->resolve($request));

        $items = ReconciliationItem::query()
            ->with('payment.order:id,order_number,status')
            ->where('status', ReconciliationItem::STATUS_OPEN)
            ->latest('id')
            ->limit(50)
            ->get();

        $events = PaymentEvent::query()->latest('id')->limit(20)->get();

        return Inertia::render('admin/payment/index', [
            'payments' => $payments,
            'reconciliationItems' => ReconciliationItemResource::collection($items)->resolve($request),
            'events' => PaymentEventResource::collection($events)->resolve($request),
            'canResolve' => $request->user()?->can(IdentityAbilities::OWNER_ONLY) === true,
            'filters' => ['status' => $status->value ?? ''],
            'statuses' => array_map(fn (PaymentStatus $s): string => $s->value, PaymentStatus::cases()),
        ]);
    }

    public function markPaid(Request $request, ReconciliationItem $reconciliationItem, ResolveReconciliationItem $action): RedirectResponse
    {
        return $this->resolve($request, $reconciliationItem, $action, true, 'Payment ditandai paid manual dan item rekonsiliasi ditutup.');
    }

    public function close(Request $request, ReconciliationItem $reconciliationItem, ResolveReconciliationItem $action): RedirectResponse
    {
        return $this->resolve($request, $reconciliationItem, $action, false, 'Item rekonsiliasi ditutup.');
    }

    private function resolve(Request $request, ReconciliationItem $item, ResolveReconciliationItem $action, bool $markPaid, string $success): RedirectResponse
    {
        /** @var array{reason: string} $validated */
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $user = $request->user();
        $role = $user?->getAttribute('role');

        try {
            $action->handle(
                itemId: $item->id,
                markPaid: $markPaid,
                reason: $validated['reason'],
                actorId: (int) $user?->getKey(),
                actorRole: $role instanceof BackedEnum ? (string) $role->value : 'owner',
                ipAddress: $request->ip(),
            );
        } catch (DomainException $e) {
            return back()->withErrors(['reconciliation' => $e->getMessage()]);
        }

        return back()->with('success', $success);
    }
}
