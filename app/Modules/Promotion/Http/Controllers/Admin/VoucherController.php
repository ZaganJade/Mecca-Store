<?php

namespace App\Modules\Promotion\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Catalog\Contracts\PromotionTargetCatalog;
use App\Modules\Promotion\Actions\CreateVoucher;
use App\Modules\Promotion\Actions\SetVoucherActive;
use App\Modules\Promotion\Actions\UpdateVoucher;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Http\Requests\StoreVoucherRequest;
use App\Modules\Promotion\Http\Requests\UpdateVoucherRequest;
use App\Modules\Promotion\Http\Resources\VoucherResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola voucher diskon dan subsidi ongkir (Story 13.1: AC-13.1, AC-13.7).
 *
 * Owner dan admin operasional (FSD 2.4). Aturan stacking dibaca dari setting
 * `promo.max_vouchers` dan baru ditegakkan saat checkout di Story 13.2.
 */
class VoucherController extends Controller
{
    public function index(Settings $settings, PromotionTargetCatalog $targetCatalog): Response
    {
        $vouchers = Voucher::query()
            ->with('targets')
            ->latest('id')
            ->paginate(20)
            ->through(fn (Voucher $voucher): array => (new VoucherResource($voucher))->resolve());

        return Inertia::render('admin/promotion/vouchers/index', [
            'vouchers' => $vouchers,
            'products' => $targetCatalog->activeProductOptions(),
            'categories' => $targetCatalog->activeCategoryOptions(),
            'defaults' => $this->defaults($settings),
        ]);
    }

    public function store(StoreVoucherRequest $request, CreateVoucher $create): RedirectResponse
    {
        $voucher = $create->handle($request->user(), $request->validated(), $request->ip());

        return $this->withOverlapWarning(
            to_route('admin.vouchers.index')->with('status', 'Voucher berhasil dibuat.'),
            $voucher,
        );
    }

    public function edit(Voucher $voucher, Settings $settings, PromotionTargetCatalog $targetCatalog): Response
    {
        $voucher->load('targets');

        return Inertia::render('admin/promotion/vouchers/edit', [
            'voucher' => (new VoucherResource($voucher))->resolve(),
            'products' => $targetCatalog->activeProductOptions(),
            'categories' => $targetCatalog->activeCategoryOptions(),
            'defaults' => $this->defaults($settings),
        ]);
    }

    public function update(
        UpdateVoucherRequest $request,
        Voucher $voucher,
        UpdateVoucher $update,
    ): RedirectResponse {
        $voucher = $update->handle($request->user(), $voucher, $request->validated(), $request->ip());

        return $this->withOverlapWarning(
            to_route('admin.vouchers.index')->with('status', 'Perubahan voucher disimpan dan dicatat di activity log.'),
            $voucher,
        );
    }

    public function updateActive(
        Request $request,
        Voucher $voucher,
        SetVoucherActive $setActive,
    ): RedirectResponse {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $isActive = (bool) $data['is_active'];
        $setActive->handle($request->user(), $voucher, $isActive, $request->ip());

        return back()->with(
            'status',
            $isActive ? 'Voucher diaktifkan.' : 'Voucher dinonaktifkan.',
        );
    }

    private function withOverlapWarning(RedirectResponse $response, Voucher $voucher): RedirectResponse
    {
        $overlaps = $voucher->is_active ? $voucher->overlappingCodes() : [];

        return $overlaps === [] ? $response : $response->with(
            'warning',
            'Periode dan target voucher ini tumpang tindih dengan: '.implode(', ', $overlaps).'. Periksa aturan stacking sebelum promo berjalan.',
        );
    }

    /**
     * @return array{per_user_quota: int, max_vouchers: array{item: int, free_shipping: int}}
     */
    private function defaults(Settings $settings): array
    {
        /** @var array<string, mixed> $maxVouchers */
        $maxVouchers = (array) $settings->get('promo.max_vouchers', [
            'item' => 1,
            'free_shipping' => 1,
        ]);

        return [
            'per_user_quota' => max(1, (int) $settings->get('promo.default_per_user_limit', 1)),
            'max_vouchers' => [
                'item' => max(0, (int) ($maxVouchers['item'] ?? 1)),
                'free_shipping' => max(0, (int) ($maxVouchers['free_shipping'] ?? 1)),
            ],
        ];
    }
}
