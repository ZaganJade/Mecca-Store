<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Actions\DeleteCustomerAddress;
use App\Modules\Customer\Actions\SaveCustomerAddress;
use App\Modules\Customer\Domain\CustomerAddress;
use App\Modules\Customer\Http\Requests\CustomerAddressRequest;
use App\Modules\Customer\Http\Resources\CustomerAddressResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola beberapa alamat pengiriman milik sendiri (FR-002, AC-1.7).
 */
class CustomerAddressController extends Controller
{
    public function index(Request $request): Response
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->oldest('id')
            ->get();

        return Inertia::render('storefront/customer/addresses', [
            'addresses' => CustomerAddressResource::collection($addresses)->resolve(),
        ]);
    }

    public function store(CustomerAddressRequest $request, SaveCustomerAddress $action): RedirectResponse
    {
        $action->handle($request->user(), $request->validated());

        return to_route('addresses.index')->with('success', 'Alamat tersimpan.');
    }

    public function update(CustomerAddressRequest $request, CustomerAddress $address, SaveCustomerAddress $action): RedirectResponse
    {
        Gate::authorize('manage', $address);

        $action->handle($request->user(), $request->validated(), $address);

        return to_route('addresses.index')->with('success', 'Alamat diperbarui.');
    }

    public function destroy(CustomerAddress $address, DeleteCustomerAddress $action): RedirectResponse
    {
        Gate::authorize('manage', $address);

        $action->handle($address);

        return to_route('addresses.index')->with('success', 'Alamat dihapus.');
    }
}
