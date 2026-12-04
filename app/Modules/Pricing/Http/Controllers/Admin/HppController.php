<?php

namespace App\Modules\Pricing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Pricing\Actions\PublishHppVersion;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Domain\HppComponent;
use App\Modules\Pricing\Domain\HppComponentType;
use App\Modules\Pricing\Domain\HppVersion;
use App\Modules\Pricing\Http\Requests\PublishHppVersionRequest;
use App\Support\JakartaTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola komponen dan versi HPP per SKU; hanya owner (FSD 2.4).
 */
class HppController extends Controller
{
    public function index(HppLookup $hpp): Response
    {
        $variants = ProductVariant::query()->with('product')->orderBy('sku')->get();
        $ids = [];

        foreach ($variants as $variant) {
            $ids[] = $variant->id;
        }

        $current = $hpp->effectiveAt($ids, now());

        return Inertia::render('admin/pricing/hpp/index', [
            'skus' => $variants->map(fn (ProductVariant $variant) => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'product_name' => $variant->product->name,
                'variant_label' => collect([$variant->color, $variant->size])->filter()->implode(' · '),
                'price_retail' => $variant->price_retail,
                'hpp' => $current[$variant->id]['hpp'],
                'is_complete' => $current[$variant->id]['is_complete'],
            ])->values(),
        ]);
    }

    public function show(Request $request, ProductVariant $variant, HppLookup $hpp, Settings $settings): Response
    {
        $versions = HppVersion::query()
            ->with('components')
            ->where('product_variant_id', $variant->id)
            ->orderByDesc('version_no')
            ->get();

        $current = $hpp->effectiveAt([$variant->id], now())[$variant->id];

        return Inertia::render('admin/pricing/hpp/show', [
            'sku' => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'product_name' => $variant->product()->value('name'),
                'price_retail' => $variant->price_retail,
            ],
            'current_version_id' => $current['hpp_version_id'],
            'versions' => $versions->map(fn (HppVersion $version) => [
                'id' => $version->id,
                'version_no' => $version->version_no,
                'effective_from' => JakartaTime::format($version->effective_from, 'd M Y'),
                'is_future' => $version->effective_from->isFuture(),
                'total' => $version->total,
                'is_complete' => $version->is_complete,
                'notes' => $version->notes,
                'components' => $version->components->map(fn (HppComponent $component) => [
                    'component' => $component->component->value,
                    'label' => $component->label,
                    'amount' => $component->amount,
                ])->values(),
            ])->values(),
            'component_types' => collect(HppComponentType::cases())->map(fn (HppComponentType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'required_components' => $settings->get('hpp.required_components', []),
        ]);
    }

    public function store(PublishHppVersionRequest $request, ProductVariant $variant, PublishHppVersion $action): RedirectResponse
    {
        $data = $request->validated();

        $action->handle(
            $variant,
            array_map(fn (array $row): array => [
                'component' => HppComponentType::from($row['component']),
                'amount' => (int) $row['amount'],
                'label' => $row['label'] ?? null,
            ], array_values($data['components'])),
            CarbonImmutable::parse($data['effective_from'], 'Asia/Jakarta')->startOfDay(),
            $request->user(),
            $data['notes'] ?? null,
        );

        return to_route('admin.hpp.show', $variant)->with('success', 'Versi HPP baru diterbitkan.');
    }
}
