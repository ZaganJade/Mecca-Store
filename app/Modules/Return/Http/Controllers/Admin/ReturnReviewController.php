<?php

namespace App\Modules\Return\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Return\Actions\ApplyReturnTransition;
use App\Modules\Return\Actions\InspectReturnItems;
use App\Modules\Return\Actions\PrepareReturnReplacement;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Domain\ReturnTransition;
use App\Modules\Return\Http\Resources\ReturnCaseResource;
use App\Modules\Return\Http\Resources\ReturnListResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReturnReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['status' => ['nullable', Rule::enum(ReturnStatus::class)]]);
        $query = ReturnCase::query()->latest('id');
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return Inertia::render('admin/return/index', [
            'returns' => $query->paginate(20)->withQueryString()->through(
                fn (ReturnCase $case): array => (new ReturnListResource($case))->resolve($request)
            ),
            'filters' => ['status' => $filters['status'] ?? ''],
            'statuses' => array_map(fn (ReturnStatus $status): array => ['value' => $status->value, 'label' => $status->label()], ReturnStatus::cases()),
        ]);
    }

    public function show(Request $request, ReturnCase $returnCase): Response
    {
        return Inertia::render('admin/return/show', [
            'return_case' => (new ReturnCaseResource($returnCase->load(['items.inspection', 'evidence', 'history', 'replacements'])))->resolve($request),
        ]);
    }

    public function decide(Request $request, ReturnCase $returnCase, ApplyReturnTransition $transitions): RedirectResponse
    {
        $data = $request->validate([
            'confirmed' => ['accepted'], 'action' => ['required', 'in:approve,reject,need_information'],
            'reason' => ['nullable', 'string', 'max:2000'], 'resolution' => ['nullable', 'in:refund,replacement'],
            'requires_physical_return' => ['nullable', 'boolean'], 'deadline' => ['nullable', 'string'],
        ]);
        $transition = match ($data['action']) {
            'approve' => ReturnTransition::Approve, 'reject' => ReturnTransition::Reject,
            'need_information' => ReturnTransition::RequestInformation,
            default => throw ValidationException::withMessages(['action' => 'Tindakan review tidak dikenal.']),
        };
        $transitions->handle($returnCase->id, $transition, $request->user(), $data);

        return to_route('admin.returns.show', $returnCase)->with('success', 'Keputusan retur dicatat.');
    }

    public function receive(Request $request, ReturnCase $returnCase, ApplyReturnTransition $transitions): RedirectResponse
    {
        $data = $request->validate(['confirmed' => ['accepted'], 'reason' => ['nullable', 'string', 'max:2000']]);
        $transitions->handle($returnCase->id, ReturnTransition::Receive, $request->user(), $data);

        return to_route('admin.returns.show', $returnCase)->with('success', 'Barang diterima; belum ada restock sampai inspeksi.');
    }

    public function inspect(Request $request, ReturnCase $returnCase, InspectReturnItems $inspect): RedirectResponse
    {
        $data = $request->validate([
            'confirmed' => ['accepted'], 'items' => ['required', 'array', 'min:1'],
            'items.*.return_item_id' => ['required', 'integer', 'distinct'],
            'items.*.result' => ['required', 'string'], 'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);
        $inspect->handle($request->user(), $returnCase->id, array_values($data['items']));

        return to_route('admin.returns.show', $returnCase)->with('success', 'Hasil inspeksi dicatat. Restock diproses hanya untuk item layak.');
    }

    public function replacement(Request $request, ReturnCase $returnCase, PrepareReturnReplacement $prepare): RedirectResponse
    {
        $request->validate(['confirmed' => ['accepted']]);
        $prepare->handle($request->user(), $returnCase->id);

        return to_route('admin.returns.show', $returnCase)->with('success', 'Order pengganti dibuat. Proses pengiriman lewat fulfillment.');
    }
}
