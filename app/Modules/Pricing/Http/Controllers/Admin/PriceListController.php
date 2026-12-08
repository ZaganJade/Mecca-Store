<?php

namespace App\Modules\Pricing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Pricing\Actions\PublishSkuPrice;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Domain\Exceptions\PriceApprovalViolation;
use App\Modules\Pricing\Domain\PriceApproval;
use App\Modules\Pricing\Domain\PriceApprovalStatus;
use App\Modules\Pricing\Domain\PriceChannel;
use App\Modules\Pricing\Domain\PricingMath;
use App\Modules\Pricing\Domain\SkuPriceList;
use App\Modules\Pricing\Http\Requests\PublishSkuPriceRequest;
use App\Modules\Pricing\Infrastructure\PriceListResolver;
use App\Support\JakartaTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola harga retail dan price list agen per SKU berreferensi versi HPP
 * (Story 10.3: AC-10.4, FR-029, BRULE-13, BRULE-26). Hanya owner (FSD 2.4).
 */
class PriceListController extends Controller
{
    public function index(
        HppLookup $hpp,
        PriceListResolver $resolver,
        Settings $settings,
    ): Response {
        $variants = ProductVariant::query()->with('product')->orderBy('sku')->get();
        $ids = [];

        foreach ($variants as $variant) {
            $ids[] = $variant->id;
        }

        $now = now();
        $currentHpp = $hpp->effectiveAt($ids, $now);
        $effectiveRetail = $resolver->effectiveRetailAt($ids, $now);
        $levels = $this->agentLevels($settings);

        /** @var array<string, array<int, SkuPriceList>> $agentMaps */
        $agentMaps = [];
        foreach ($levels as $level) {
            $agentMaps[$level['code']] = $resolver->effectiveAgentAt($ids, $level['code'], $now);
        }

        $skus = $variants->map(function (ProductVariant $variant) use ($currentHpp, $effectiveRetail, $levels, $agentMaps): array {
            $retailEntry = $effectiveRetail[$variant->id] ?? null;
            $retailPrice = $retailEntry !== null ? $retailEntry->price : $variant->price_retail;
            $hppTotal = $currentHpp[$variant->id]['hpp'] ?? null;

            $agentPrices = [];
            foreach ($levels as $level) {
                $override = $agentMaps[$level['code']][$variant->id] ?? null;
                $computed = $retailPrice - intdiv($retailPrice * $level['discount_bps'] + 5_000, 10_000);

                $agentPrices[] = [
                    'level_code' => $level['code'],
                    'level_label' => $level['label'],
                    'price' => $override !== null ? $override->price : $computed,
                    'is_override' => $override !== null,
                    'hpp_version_id' => $override?->hpp_version_id,
                ];
            }

            return [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'product_name' => $variant->product->name,
                'variant_label' => collect([$variant->color, $variant->size])->filter()->implode(' · '),
                'hpp' => $hppTotal,
                'hpp_complete' => $currentHpp[$variant->id]['is_complete'] ?? false,
                'retail_price' => $retailPrice,
                'retail_from_price_list' => $retailEntry !== null,
                'retail_margin_bps' => $hppTotal !== null ? PricingMath::marginBps($retailPrice, $hppTotal) : null,
                'agent_prices' => $agentPrices,
            ];
        })->values()->all();

        return Inertia::render('admin/pricing/prices/index', [
            'skus' => $skus,
            'agent_levels' => $levels,
            'floors' => [
                'retail_bps' => (int) $settings->get(PriceChannel::Retail->floorSettingKey(), 0),
                'agent_bps' => (int) $settings->get(PriceChannel::Agent->floorSettingKey(), 0),
            ],
        ]);
    }

    public function show(
        ProductVariant $variant,
        HppLookup $hpp,
        PriceListResolver $resolver,
        Settings $settings,
    ): Response {
        $now = now();
        $currentHpp = $hpp->effectiveAt([$variant->id], $now)[$variant->id];
        $effectiveRetail = $resolver->effectiveRetailAt([$variant->id], $now)[$variant->id] ?? null;
        $retailPrice = $effectiveRetail !== null ? $effectiveRetail->price : $variant->price_retail;
        $levels = $this->agentLevels($settings);

        $effectiveIds = [];
        if ($effectiveRetail !== null) {
            $effectiveIds[] = $effectiveRetail->id;
        }

        $agentSummary = [];
        foreach ($levels as $level) {
            $override = $resolver->effectiveAgentAt([$variant->id], $level['code'], $now)[$variant->id] ?? null;
            if ($override !== null) {
                $effectiveIds[] = $override->id;
            }
            $computed = $retailPrice - intdiv($retailPrice * $level['discount_bps'] + 5_000, 10_000);
            $agentSummary[] = [
                'level_code' => $level['code'],
                'level_label' => $level['label'],
                'price' => $override !== null ? $override->price : $computed,
                'is_override' => $override !== null,
                'hpp_version_id' => $override?->hpp_version_id,
            ];
        }

        $history = SkuPriceList::query()
            ->with(['hppVersion', 'author'])
            ->where('product_variant_id', $variant->id)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get()
            ->map(fn (SkuPriceList $entry): array => [
                'id' => $entry->id,
                'channel' => $entry->channel->value,
                'channel_label' => $entry->channel->label(),
                'agent_level_code' => $entry->agent_level_code,
                'price' => $entry->price,
                'margin_bps' => $entry->margin_bps,
                'margin_percent' => $entry->margin_bps !== null ? PricingMath::formatBpsPercent($entry->margin_bps) : null,
                'hpp_version_id' => $entry->hpp_version_id,
                'hpp_version_no' => $entry->hppVersion?->version_no,
                'hpp_total' => $entry->hppVersion?->total,
                'effective_from' => JakartaTime::format($entry->effective_from, 'd M Y'),
                'is_effective' => in_array($entry->id, $effectiveIds, true),
                'is_future' => $entry->effective_from->isFuture(),
                'notes' => $entry->notes,
                'author_name' => $entry->author->name ?? '-',
                'price_approval_id' => $entry->price_approval_id,
            ])
            ->values()
            ->all();

        $pendingApprovals = PriceApproval::query()
            ->where('product_variant_id', $variant->id)
            ->where('status', PriceApprovalStatus::Pending->value)
            ->latest('id')
            ->get()
            ->map(fn (PriceApproval $approval): array => [
                'id' => $approval->id,
                'channel' => $approval->channel->value,
                'channel_label' => $approval->channel->label(),
                'agent_level_code' => $approval->agent_level_code,
                'proposed_price' => $approval->proposed_price,
                'margin_bps' => $approval->margin_bps,
                'margin_percent' => PricingMath::formatBpsPercent($approval->margin_bps),
                'floor_margin_bps' => $approval->floor_margin_bps,
                'floor_margin_percent' => PricingMath::formatBpsPercent($approval->floor_margin_bps),
                'effective_from' => $approval->effective_from !== null
                    ? JakartaTime::format($approval->effective_from, 'd M Y')
                    : null,
                'reason' => $approval->reason,
            ])
            ->values()
            ->all();

        return Inertia::render('admin/pricing/prices/show', [
            'sku' => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'product_name' => (string) $variant->product()->value('name'),
                'catalog_price_retail' => $variant->price_retail,
                'effective_retail_price' => $retailPrice,
                'hpp' => $currentHpp['hpp'],
                'hpp_version_id' => $currentHpp['hpp_version_id'],
                'hpp_complete' => $currentHpp['is_complete'],
            ],
            'agent_levels' => $levels,
            'agent_summary' => $agentSummary,
            'floors' => [
                'retail_bps' => (int) $settings->get(PriceChannel::Retail->floorSettingKey(), 0),
                'agent_bps' => (int) $settings->get(PriceChannel::Agent->floorSettingKey(), 0),
            ],
            'history' => $history,
            'pending_approvals' => $pendingApprovals,
        ]);
    }

    public function store(
        PublishSkuPriceRequest $request,
        ProductVariant $variant,
        PublishSkuPrice $action,
    ): RedirectResponse {
        $data = $request->validated();
        $channel = PriceChannel::from((string) $data['channel']);
        $effectiveFrom = CarbonImmutable::parse((string) $data['effective_from'], 'Asia/Jakarta')->startOfDay();

        try {
            $result = $action->handle(
                variant: $variant,
                channel: $channel,
                price: (int) $data['price'],
                effectiveFrom: $effectiveFrom,
                actor: $request->user(),
                agentLevelCode: $channel === PriceChannel::Agent ? (string) $data['agent_level_code'] : null,
                notes: isset($data['notes']) ? (string) $data['notes'] : null,
            );
        } catch (PriceApprovalViolation $e) {
            return back()->withErrors(['price' => $e->getMessage()]);
        }

        if ($result->requiresApproval()) {
            return to_route('admin.pricing.prices.show', $variant)
                ->with('status', 'Harga di bawah floor margin. Permintaan approval price_below_floor dibuat; harga lama tetap berlaku sampai disetujui owner.');
        }

        return to_route('admin.pricing.prices.show', $variant)
            ->with('success', 'Harga baru berhasil diterbitkan ke price list.');
    }

    /**
     * @return list<array{code: string, label: string, discount_bps: int}>
     */
    private function agentLevels(Settings $settings): array
    {
        /** @var list<array<string, mixed>> $raw */
        $raw = (array) $settings->get('agent.levels', []);
        $levels = [];

        foreach ($raw as $row) {
            if (! isset($row['code'])) {
                continue;
            }

            $levels[] = [
                'code' => (string) $row['code'],
                'label' => (string) ($row['label'] ?? ucfirst((string) $row['code'])),
                'discount_bps' => (int) ($row['discount_bps'] ?? 0),
            ];
        }

        return $levels;
    }
}
