<?php

namespace App\Modules\Customer\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Customer\Actions\RecordCustomerServiceNote;
use App\Modules\Customer\Domain\CustomerServiceNote;
use App\Modules\Customer\Http\Requests\StoreCustomerNoteRequest;
use App\Modules\Customer\Http\Resources\CustomerResource;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Http\Resources\OrderSummaryResource;
use App\Support\JakartaTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin melihat pelanggan, riwayat order, dan mencatat catatan layanan (FR-032, UC-017).
 *
 * Scope data: halaman ini hanya menyajikan pelanggan dan agen. Staf tidak muncul di
 * daftar, dan detail dibatasi pada data pelanggan yang diminta (FSD 2.4, AC-11.7).
 */
class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->toString());
        $role = $request->string('role')->toString();

        $customers = User::query()
            ->whereIn('role', [UserRole::Customer->value, UserRole::Agent->value])
            ->when(UserRole::tryFrom($role) !== null, fn ($query) => $query->where('role', $role))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->withCount('orders')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $customer): array => (new CustomerResource($customer))->resolve());

        return Inertia::render('admin/customer/customers/index', [
            'customers' => $customers,
            'filters' => ['q' => $search, 'role' => $role],
            'roles' => [
                ['value' => UserRole::Customer->value, 'label' => UserRole::Customer->label()],
                ['value' => UserRole::Agent->value, 'label' => UserRole::Agent->label()],
            ],
        ]);
    }

    public function show(Request $request, User $customer): Response
    {
        abort_unless(
            in_array($customer->role, [UserRole::Customer, UserRole::Agent], true),
            404,
        );

        $orders = Order::query()
            ->where('customer_id', $customer->id)
            ->withCount('items')
            ->latest('placed_at')
            ->latest('id')
            ->limit(20)
            ->get();

        $notes = CustomerServiceNote::query()
            ->with('author')
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'notes_page')
            ->withQueryString()
            ->through(fn (CustomerServiceNote $note): array => [
                'id' => $note->id,
                'note' => $note->note,
                'order_number' => $note->order_number,
                'author_name' => $note->author?->name,
                'created_at_display' => JakartaTime::format($note->created_at),
            ]);

        return Inertia::render('admin/customer/customers/show', [
            'customer' => [
                ...(new CustomerResource($customer->loadCount('orders')))->resolve(),
                'registered_at_display' => JakartaTime::format($customer->created_at),
            ],
            'orders' => OrderSummaryResource::collection($orders)->resolve(),
            'notes' => $notes,
        ]);
    }

    public function storeNote(
        StoreCustomerNoteRequest $request,
        User $customer,
        RecordCustomerServiceNote $action,
    ): RedirectResponse {
        $data = $request->validated();

        $action->handle(
            $request->user(),
            $customer,
            $data['note'],
            $data['order_number'] ?? null,
        );

        return back()->with('status', 'Catatan layanan tersimpan.');
    }
}
