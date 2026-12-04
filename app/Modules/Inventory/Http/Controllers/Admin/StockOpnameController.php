<?php

namespace App\Modules\Inventory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Inventory\Actions\CreateStockOpname;
use App\Modules\Inventory\Actions\DecideStockOpname;
use App\Modules\Inventory\Actions\SubmitStockOpname;
use App\Modules\Inventory\Domain\StockBalance;
use App\Modules\Inventory\Domain\StockOpname;
use App\Modules\Inventory\Domain\StockOpnameStatus;
use App\Modules\Inventory\Http\Requests\StoreStockOpnameRequest;
use App\Modules\Inventory\Http\Resources\StockOpnameResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Stock opname admin: buat draft, ajukan (job hitung variance), lalu owner memutuskan.
 */
class StockOpnameController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $opnames = StockOpname::query()
            ->with(['creator', 'decider'])
            ->withCount('lines')
            ->when(StockOpnameStatus::tryFrom($status) !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (StockOpname $opname): array => (new StockOpnameResource($opname))->resolve());

        return Inertia::render('admin/inventory/opnames/index', [
            'opnames' => $opnames,
            'filters' => ['status' => $status],
            'statuses' => array_map(
                fn (StockOpnameStatus $item): array => ['value' => $item->value, 'label' => $item->label()],
                StockOpnameStatus::cases(),
            ),
        ]);
    }

    public function create(): Response
    {
        $balances = StockBalance::query()
            ->with('variant.product')
            ->orderBy('id')
            ->get();

        return Inertia::render('admin/inventory/opnames/create', [
            'balances' => $balances->map(fn (StockBalance $balance): array => [
                'variant_id' => $balance->product_variant_id,
                'sku' => $balance->variant?->sku,
                'product_name' => $balance->variant?->product?->name,
                'on_hand' => $balance->on_hand,
            ])->values()->all(),
        ]);
    }

    public function store(StoreStockOpnameRequest $request, CreateStockOpname $action): RedirectResponse
    {
        $data = $request->validated();

        /** @var array<int, int> $counts */
        $counts = [];
        foreach ($data['counts'] as $variantId => $counted) {
            $counts[(int) $variantId] = (int) $counted;
        }

        $opname = $action->handle($request->user(), $counts, $data['notes'] ?? null);

        return redirect()
            ->route('admin.stock.opnames.show', $opname)
            ->with('status', 'Opname '.$opname->code.' dibuat sebagai draf.');
    }

    public function show(StockOpname $opname): Response
    {
        $opname->load(['creator', 'decider', 'lines.variant.product']);

        $lines = $opname->lines;

        return Inertia::render('admin/inventory/opnames/show', [
            'opname' => [
                ...(new StockOpnameResource($opname))->resolve(),
                'lines_count' => $lines->count(),
                'variance_total' => (int) $lines->sum('variance'),
                'variance_value_total' => (int) $lines->sum('variance_value'),
                'lines' => $lines->map(fn ($line): array => [
                    'id' => $line->id,
                    'sku' => $line->variant?->sku,
                    'product_name' => $line->variant?->product?->name,
                    'system_on_hand' => $line->system_on_hand,
                    'counted_on_hand' => $line->counted_on_hand,
                    'variance' => $line->variance,
                    'variance_value' => $line->variance_value,
                ])->values()->all(),
            ],
            'can_decide' => $opname->status->canMoveTo(StockOpnameStatus::Applied)
                && $opname->variance_computed_at !== null
                && request()->user()?->role === UserRole::Owner,
        ]);
    }

    public function submit(Request $request, StockOpname $opname, SubmitStockOpname $action): RedirectResponse
    {
        $action->handle($opname, $request->user());

        return back()->with('status', 'Opname diajukan dan variance dihitung ulang.');
    }

    public function approve(Request $request, StockOpname $opname, DecideStockOpname $action): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $action->approve($opname, $request->user(), $data['reason'] ?? null);

        return back()->with('status', 'Opname diterapkan; saldo stok sudah disesuaikan.');
    }

    public function reject(Request $request, StockOpname $opname, DecideStockOpname $action): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $action->reject($opname, $request->user(), $data['reason']);

        return back()->with('status', 'Opname ditolak; saldo tidak berubah.');
    }

    public function cancel(Request $request, StockOpname $opname, DecideStockOpname $action): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $action->cancel($opname, $request->user(), $data['reason']);

        return back()->with('status', 'Opname dibatalkan tanpa mutasi saldo.');
    }
}
