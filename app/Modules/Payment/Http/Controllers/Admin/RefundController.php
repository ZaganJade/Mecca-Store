<?php

namespace App\Modules\Payment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Payment\Actions\CompleteManualRefund;
use App\Modules\Payment\Actions\DecideRefundApproval;
use App\Modules\Payment\Actions\FailManualRefund;
use App\Modules\Payment\Actions\RequestRefundApproval;
use App\Modules\Payment\Actions\RetryFailedRefund;
use App\Modules\Payment\Contracts\Data\RequestRefundCommand;
use App\Modules\Payment\Contracts\Refunds;
use App\Modules\Payment\Domain\Exceptions\InvalidRefundTransition;
use App\Modules\Payment\Domain\Exceptions\RefundApprovalRequired;
use App\Modules\Payment\Domain\Exceptions\RefundLimitExceeded;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\Refund;
use App\Modules\Payment\Domain\RefundApproval;
use App\Modules\Payment\Domain\RefundApprovalStatus;
use App\Modules\Payment\Domain\RefundChannel;
use App\Modules\Payment\Domain\RefundStatus;
use App\Modules\Payment\Http\Resources\RefundApprovalResource;
use App\Modules\Payment\Http\Resources\RefundResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class RefundController extends Controller
{
    public function index(Request $request, Settings $settings): Response
    {
        $statusFilter = $request->string('status')->toString();
        $channelFilter = $request->string('channel')->toString();

        $query = Refund::query()
            ->with(['payment.order', 'requester', 'approver', 'reconciliationItem'])
            ->latest('id');

        if ($statusFilter !== '' && RefundStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($channelFilter !== '' && RefundChannel::tryFrom($channelFilter) !== null) {
            $query->where('channel', $channelFilter);
        }

        $refunds = $query->paginate(15)->withQueryString();

        $pendingApprovals = RefundApproval::query()
            ->with(['payment.order', 'requester', 'decider'])
            ->where('status', RefundApprovalStatus::Pending->value)
            ->latest('id')
            ->get();

        $eligiblePayments = Payment::query()
            ->with('order')
            ->whereIn('status', [
                PaymentStatus::Paid->value,
                PaymentStatus::PartiallyRefunded->value,
            ])
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(function (Payment $payment): array {
                return [
                    'id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'order_number' => $payment->order->order_number ?? '#'.$payment->order_id,
                    'method' => $payment->method,
                    'is_cod' => $payment->isCod(),
                    'paid_amount' => $payment->amount,
                    'remaining_eligible_amount' => $payment->remainingEligibleRefundAmount(),
                ];
            })
            ->filter(fn (array $item): bool => $item['remaining_eligible_amount'] > 0)
            ->values()
            ->all();

        $threshold = max(0, (int) ($settings->get('refund.approval_threshold', 0) ?? 0));
        $user = $request->user();
        $canApprove = $user instanceof User && Gate::forUser($user)->allows(IdentityGates::OWNER_ONLY);

        return Inertia::render('admin/payment/refunds', [
            'refunds' => RefundResource::collection($refunds)->resolve($request),
            'pendingApprovals' => RefundApprovalResource::collection($pendingApprovals)->resolve($request),
            'eligiblePayments' => $eligiblePayments,
            'pagination' => [
                'page' => $refunds->currentPage(),
                'last_page' => $refunds->lastPage(),
                'previous_url' => $refunds->previousPageUrl(),
                'next_url' => $refunds->nextPageUrl(),
            ],
            'filters' => [
                'status' => $statusFilter,
                'channel' => $channelFilter,
            ],
            'approvalThreshold' => $threshold,
            'canApprove' => $canApprove,
            'summary' => [
                'processing' => Refund::query()->where('status', RefundStatus::Processing->value)->count(),
                'succeeded' => Refund::query()->where('status', RefundStatus::Succeeded->value)->count(),
                'failed' => Refund::query()->where('status', RefundStatus::Failed->value)->count(),
                'pending_approvals' => $pendingApprovals->count(),
            ],
        ]);
    }

    public function store(
        Request $request,
        Settings $settings,
        Refunds $refunds,
        RequestRefundApproval $requestApproval,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        /** @var array{
         *     payment_id: int,
         *     amount: int,
         *     idempotency_key: string,
         *     return_id?: int|null,
         *     return_number?: string|null,
         *     reason: string,
         *     confirmed: bool,
         *     manual_transfer_reference?: string|null,
         *     bank_name?: string|null,
         *     account_number?: string|null,
         *     account_holder?: string|null
         * } $validated
         */
        $validated = $request->validate([
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'return_id' => ['nullable', 'integer'],
            'return_number' => ['nullable', 'string', 'max:45'],
            'reason' => ['required', 'string', 'max:1000'],
            'confirmed' => ['accepted'],
            'manual_transfer_reference' => ['nullable', 'string', 'max:150'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'account_holder' => ['nullable', 'string', 'max:120'],
        ]);

        $manualDetails = array_filter([
            'bank_name' => isset($validated['bank_name']) ? trim($validated['bank_name']) : null,
            'account_number' => isset($validated['account_number']) ? trim($validated['account_number']) : null,
            'account_holder' => isset($validated['account_holder']) ? trim($validated['account_holder']) : null,
        ], fn (?string $value): bool => $value !== null && $value !== '');

        $threshold = max(0, (int) ($settings->get('refund.approval_threshold', 0) ?? 0));
        $isOwner = Gate::forUser($user)->allows(IdentityGates::OWNER_ONLY);
        $amount = (int) $validated['amount'];

        try {
            if ($amount > $threshold && ! $isOwner) {
                $requestApproval->handle(
                    paymentId: (int) $validated['payment_id'],
                    amount: $amount,
                    idempotencyKey: $validated['idempotency_key'],
                    reason: $validated['reason'],
                    confirmed: true,
                    actor: $user,
                    returnId: isset($validated['return_id']) ? (int) $validated['return_id'] : null,
                    returnNumber: $validated['return_number'] ?? null,
                    manualTransferDetails: $manualDetails !== [] ? $manualDetails : null,
                );

                return back()->with(
                    'success',
                    'Nominal melebihi ambang approval. Pengajuan refund masuk antrean persetujuan Owner.'
                );
            }

            $summary = $refunds->request(new RequestRefundCommand(
                paymentId: (int) $validated['payment_id'],
                amount: $amount,
                idempotencyKey: $validated['idempotency_key'],
                reason: $validated['reason'],
                confirmed: true,
                actor: $user,
                returnId: isset($validated['return_id']) ? (int) $validated['return_id'] : null,
                returnNumber: $validated['return_number'] ?? null,
                manualTransferReference: $validated['manual_transfer_reference'] ?? null,
                manualTransferDetails: $manualDetails !== [] ? $manualDetails : null,
                ipAddress: $request->ip(),
            ));
        } catch (RefundLimitExceeded|RefundApprovalRequired|InvalidRefundTransition $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        $message = match ($summary->status) {
            RefundStatus::Succeeded->value => "Refund {$summary->refundNumber} berhasil diproses.",
            RefundStatus::Failed->value => "Refund {$summary->refundNumber} gagal dari provider dan masuk antrean rekonsiliasi.",
            default => "Refund {$summary->refundNumber} berstatus processing.",
        };

        return back()->with('success', $message);
    }

    public function decideApproval(
        Request $request,
        RefundApproval $refundApproval,
        DecideRefundApproval $action,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        /** @var array{decision: string, notes?: string|null, confirmed: bool, manual_transfer_reference?: string|null} $validated */
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'confirmed' => ['accepted'],
            'manual_transfer_reference' => ['nullable', 'string', 'max:150'],
        ]);

        $approve = $validated['decision'] === 'approve';

        try {
            $result = $action->handle(
                approvalId: $refundApproval->id,
                approve: $approve,
                notes: (string) ($validated['notes'] ?? ''),
                confirmed: true,
                owner: $user,
                manualTransferReference: $validated['manual_transfer_reference'] ?? null,
            );
        } catch (RefundLimitExceeded|InvalidRefundTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        if (! $approve) {
            return back()->with('success', 'Pengajuan approval refund ditolak.');
        }

        $refundNumber = $result['refund']->refundNumber ?? '';

        return back()->with('success', "Approval disetujui dan refund {$refundNumber} diproses.");
    }

    public function retry(
        Request $request,
        Refund $refund,
        RetryFailedRefund $action,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        /** @var array{reason: string, confirmed: bool} $validated */
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'confirmed' => ['accepted'],
        ]);

        try {
            $summary = $action->handle(
                refundId: $refund->id,
                reason: $validated['reason'],
                confirmed: true,
                actor: $user,
            );
        } catch (RefundLimitExceeded|InvalidRefundTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        $message = $summary->status === RefundStatus::Succeeded->value
            ? "Retry refund {$summary->refundNumber} berhasil."
            : "Retry refund {$summary->refundNumber} diproses dengan status {$summary->status}.";

        return back()->with('success', $message);
    }

    public function completeManual(
        Request $request,
        Refund $refund,
        CompleteManualRefund $action,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        /** @var array{manual_transfer_reference: string, notes?: string|null, confirmed: bool} $validated */
        $validated = $request->validate([
            'manual_transfer_reference' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'confirmed' => ['accepted'],
        ]);

        try {
            $summary = $action->handle(
                refundId: $refund->id,
                transferReference: $validated['manual_transfer_reference'],
                notes: (string) ($validated['notes'] ?? ''),
                confirmed: true,
                actor: $user,
            );
        } catch (InvalidRefundTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', "Transfer manual refund {$summary->refundNumber} ditandai berhasil.");
    }

    public function failManual(
        Request $request,
        Refund $refund,
        FailManualRefund $action,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        /** @var array{reason: string, confirmed: bool} $validated */
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'confirmed' => ['accepted'],
        ]);

        try {
            $summary = $action->handle(
                refundId: $refund->id,
                reason: $validated['reason'],
                confirmed: true,
                actor: $user,
            );
        } catch (InvalidRefundTransition $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', "Refund manual {$summary->refundNumber} ditandai gagal dan masuk rekonsiliasi.");
    }
}
