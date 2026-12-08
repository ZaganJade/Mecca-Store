<?php

namespace App\Modules\Return\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Order\Contracts\ReturnableOrders;
use App\Modules\Return\Actions\ReturnEligibility;
use App\Modules\Return\Actions\SubmitReturn;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Http\Resources\ReturnCaseResource;
use App\Modules\Return\Http\Resources\ReturnFormResource;
use App\Modules\Return\Http\Resources\ReturnListResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReturnController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('storefront/return/index', [
            'returns' => ReturnCase::query()->where('customer_id', $request->user()->id)->latest('id')->paginate(10)->through(
                fn (ReturnCase $case): array => (new ReturnListResource($case))->resolve($request)
            ),
        ]);
    }

    public function create(Request $request, string $orderNumber, ReturnableOrders $orders, ReturnEligibility $eligibility, Settings $settings): Response|RedirectResponse
    {
        $order = $orders->findOwned($orderNumber, $request->user()->id);
        abort_if($order === null, 404);
        try {
            $expires = $eligibility->assertWithinWindow($order);
        } catch (ValidationException $exception) {
            return to_route('orders.show', ['order' => $orderNumber])->withErrors($exception->errors());
        }

        return Inertia::render('storefront/return/create', [
            'order' => (new ReturnFormResource(['order' => $order, 'expires' => $expires, 'quantities' => $eligibility->quantities($order)]))->resolve($request),
            'requirements' => [
                'min_photos' => (int) $settings->get('return.min_photos'), 'max_files' => (int) $settings->get('upload.max_files'),
                'max_mb' => (int) $settings->get('upload.max_mb'),
            ],
        ]);
    }

    public function store(Request $request, string $orderNumber, SubmitReturn $submit): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer', 'distinct'], 'items.*.quantity' => ['required', 'integer', 'min:1'],
            'reason_code' => ['required', 'string'], 'reason' => ['required', 'string'],
            'requested_resolution' => ['required', 'string'],
            'photos' => ['nullable', 'array'], 'photos.*' => ['file'],
        ]);
        $photos = [];
        $files = $request->file('photos', []);
        if (! is_array($files)) {
            throw ValidationException::withMessages(['photos' => 'Pilih foto bukti yang valid.']);
        }
        $photos = array_values($files);
        $case = $submit->handle($request->user(), $orderNumber, [
            'items' => array_values(array_map(fn (array $line): array => [
                'order_item_id' => (int) $line['order_item_id'], 'quantity' => (int) $line['quantity'],
            ], $data['items'])),
            'reason_code' => $data['reason_code'], 'reason' => $data['reason'], 'requested_resolution' => $data['requested_resolution'],
        ], $photos);

        return to_route('returns.show', $case)->with('success', 'Pengajuan retur diterima untuk ditinjau.');
    }

    public function show(Request $request, ReturnCase $returnCase): Response
    {
        abort_unless($returnCase->customer_id === $request->user()->id, 404);

        return Inertia::render('storefront/return/show', [
            'return_case' => (new ReturnCaseResource($returnCase->load(['items.inspection', 'evidence', 'history', 'replacements'])))->resolve($request),
        ]);
    }
}
