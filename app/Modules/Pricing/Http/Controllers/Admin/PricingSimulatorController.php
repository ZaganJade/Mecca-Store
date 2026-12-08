<?php

namespace App\Modules\Pricing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Pricing\Actions\DecidePriceApproval;
use App\Modules\Pricing\Actions\RequestPriceBelowFloorApproval;
use App\Modules\Pricing\Actions\SimulatePricing;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Domain\Exceptions\PriceApprovalViolation;
use App\Modules\Pricing\Domain\PriceApproval;
use App\Modules\Pricing\Domain\PriceChannel;
use App\Modules\Pricing\Domain\PricingMath;
use App\Modules\Pricing\Http\Requests\DecidePriceApprovalRequest;
use App\Modules\Pricing\Http\Requests\StorePriceApprovalRequest;
use App\Support\JakartaTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Pricing simulator dan margin guard untuk owner (Story 10.2: AC-10.3, AC-10.5, FR-028, FR-030).
 *
 * Semua perhitungan margin bps dan evaluasi floor dikerjakan server-side (AD-10, SEC-03).
 */
class PricingSimulatorController extends Controller
{
    public function index(
        Request $request,
        HppLookup $hpp,
        Settings $settings,
        SimulatePricing $simulate,
    ): Response {
        $variants = ProductVariant::query()->with('product')->orderBy('sku')->get();
        $ids = [];

        foreach ($variants as $variant) {
            $ids[] = $variant->id;
        }

        $currentHpp = $hpp->effectiveAt($ids, now());

        $skus = $variants->map(fn (ProductVariant $variant): array => [
            'id' => $variant->id,
            'sku' => $variant->sku,
            'product_name' => $variant->product->name,
            'variant_label' => collect([$variant->color, $variant->size])->filter()->implode(' · '),
            'price_retail' => $variant->price_retail,
            'hpp' => $currentHpp[$variant->id]['hpp'],
            'is_complete' => $currentHpp[$variant->id]['is_complete'],
        ])->values()->all();

        $selectedVariantId = $request->integer('variant_id') ?: ($variants->first()->id ?? null);
        $channel = PriceChannel::tryFrom((string) $request->query('channel', 'retail')) ?? PriceChannel::Retail;
        $mode = $request->query('mode') === 'markup' ? 'markup' : 'price';
        $inputPrice = $request->filled('price') ? max(1, $request->integer('price')) : null;
        $inputMarkupBps = $request->filled('markup_bps') ? max(0, $request->integer('markup_bps')) : null;

        $simulation = null;
        $simulationError = null;

        if ($selectedVariantId !== null) {
            $selectedVariant = $variants->firstWhere('id', $selectedVariantId);

            if ($selectedVariant !== null) {
                $priceToRun = $mode === 'price'
                    ? ($inputPrice ?? $selectedVariant->price_retail)
                    : null;
                $markupToRun = $mode === 'markup' ? ($inputMarkupBps ?? 5000) : null;

                try {
                    $simulation = $simulate->handle(
                        variantId: $selectedVariant->id,
                        channel: $channel,
                        price: $priceToRun,
                        markupBps: $markupToRun,
                    )->toArray();
                } catch (InvalidArgumentException $e) {
                    $simulationError = $e->getMessage();
                }
            }
        }

        $approvals = PriceApproval::query()
            ->with(['variant.product', 'requester', 'decider'])
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (PriceApproval $approval): array => [
                'id' => $approval->id,
                'approval_type' => $approval->approval_type,
                'sku_id' => $approval->product_variant_id,
                'sku' => $approval->variant->sku ?? '-',
                'product_name' => $approval->variant->product->name ?? '-',
                'channel' => $approval->channel->value,
                'channel_label' => $approval->channel->label(),
                'hpp_snapshot' => $approval->hpp_snapshot,
                'current_price' => $approval->current_price,
                'proposed_price' => $approval->proposed_price,
                'margin_bps' => $approval->margin_bps,
                'margin_percent' => PricingMath::formatBpsPercent($approval->margin_bps),
                'floor_margin_bps' => $approval->floor_margin_bps,
                'floor_margin_percent' => PricingMath::formatBpsPercent($approval->floor_margin_bps),
                'status' => $approval->status->value,
                'status_label' => $approval->status->label(),
                'reason' => $approval->reason,
                'decision_reason' => $approval->decision_reason,
                'requested_by_name' => $approval->requester->name ?? '-',
                'decided_by_name' => $approval->decider?->name,
                'created_at' => JakartaTime::format($approval->created_at, 'd M Y H:i'),
                'decided_at' => $approval->decided_at !== null
                    ? JakartaTime::format($approval->decided_at, 'd M Y H:i')
                    : null,
            ])
            ->values()
            ->all();

        return Inertia::render('admin/pricing/simulator/index', [
            'skus' => $skus,
            'filters' => [
                'variant_id' => $selectedVariantId,
                'channel' => $channel->value,
                'mode' => $mode,
                'price' => $inputPrice,
                'markup_bps' => $inputMarkupBps,
            ],
            'floors' => [
                'retail_bps' => (int) $settings->get(PriceChannel::Retail->floorSettingKey(), 0),
                'agent_bps' => (int) $settings->get(PriceChannel::Agent->floorSettingKey(), 0),
            ],
            'simulation' => $simulation,
            'simulation_error' => $simulationError,
            'approvals' => $approvals,
        ]);
    }

    public function requestApproval(
        StorePriceApprovalRequest $request,
        RequestPriceBelowFloorApproval $action,
    ): RedirectResponse {
        $data = $request->validated();
        /** @var ProductVariant $variant */
        $variant = ProductVariant::query()->findOrFail((int) $data['product_variant_id']);
        $channel = PriceChannel::from((string) $data['channel']);

        try {
            $action->handle(
                variant: $variant,
                channel: $channel,
                proposedPrice: (int) $data['proposed_price'],
                actor: $request->user(),
                reason: (string) $data['reason'],
                ipAddress: $request->ip(),
            );
        } catch (PriceApprovalViolation $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }

        return to_route('admin.pricing.simulator', [
            'variant_id' => $variant->id,
            'channel' => $channel->value,
            'price' => (int) $data['proposed_price'],
        ])->with('success', 'Permintaan approval price_below_floor berhasil dicatat.');
    }

    public function approve(
        DecidePriceApprovalRequest $request,
        PriceApproval $approval,
        DecidePriceApproval $action,
    ): RedirectResponse {
        try {
            $action->approve($approval, $request->user(), $request->validated('decision_reason'), $request->ip());
        } catch (PriceApprovalViolation $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }

        return to_route('admin.pricing.simulator')
            ->with('success', 'Approval harga di bawah floor disetujui.');
    }

    public function reject(
        DecidePriceApprovalRequest $request,
        PriceApproval $approval,
        DecidePriceApproval $action,
    ): RedirectResponse {
        try {
            $action->reject($approval, $request->user(), (string) $request->validated('decision_reason', ''), $request->ip());
        } catch (PriceApprovalViolation $e) {
            return back()->withErrors(['decision_reason' => $e->getMessage()]);
        }

        return to_route('admin.pricing.simulator')
            ->with('success', 'Approval harga di bawah floor ditolak. Harga lama tetap berlaku.');
    }
}
