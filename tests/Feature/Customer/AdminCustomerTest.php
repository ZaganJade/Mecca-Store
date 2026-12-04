<?php

use App\Models\User;
use App\Modules\Customer\Domain\CustomerServiceNote;
use App\Modules\Order\Domain\Order;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Story 11.1 — Admin Pelanggan (AC-11.1, AC-11.7)

it('AC-11.1 menampilkan daftar pelanggan beserta jumlah order', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create(['name' => 'Rina Pelanggan']);
    Order::factory()->count(2)->create(['customer_id' => $customer->id]);

    $this->actingAs($admin)
        ->get(route('admin.customers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/customer/customers/index')
            ->where('customers.data.0.name', 'Rina Pelanggan')
            ->where('customers.data.0.orders_count', 2)
        );
});

it('AC-11.7 daftar pelanggan tidak memuat staf internal', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    User::factory()->create(['name' => 'Pelanggan Biasa']);

    $response = $this->actingAs($admin)->get(route('admin.customers.index'));

    $names = collect($response->viewData('page')['props']['customers']['data'])->pluck('name');

    expect($names)->toContain('Pelanggan Biasa')
        ->and($names)->not->toContain($admin->name)
        ->and($names)->not->toContain($owner->name);
});

it('AC-11.1 memfilter pelanggan berdasarkan kata kunci dan peran', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.test']);
    User::factory()->agent()->create(['name' => 'Agen Mekkah']);

    $this->actingAs($admin)
        ->get(route('admin.customers.index', ['q' => 'Budi']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('customers.data', 1)
            ->where('customers.data.0.name', 'Budi Santoso')
        );

    $this->actingAs($admin)
        ->get(route('admin.customers.index', ['role' => 'agent']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('customers.data', 1)
            ->where('customers.data.0.name', 'Agen Mekkah')
        );
});

it('AC-11.1 menampilkan detail pelanggan dengan riwayat order dan catatan', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create(['name' => 'Sari Dewi']);
    Order::factory()->create(['customer_id' => $customer->id]);

    $this->actingAs($admin)
        ->post(route('admin.customers.notes.store', $customer), [
            'note' => 'Pelanggan minta ganti ukuran',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->get(route('admin.customers.show', $customer))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/customer/customers/show')
            ->where('customer.name', 'Sari Dewi')
            ->has('orders', 1)
            ->has('notes.data', 1)
            ->where('notes.data.0.note', 'Pelanggan minta ganti ukuran')
            ->where('notes.data.0.author_name', $admin->name)
        );
});

it('AC-11.1 catatan layanan tercatat di activity log', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.customers.notes.store', $customer), ['note' => 'Follow up retur'])
        ->assertRedirect();

    $log = DB::table('activity_logs')
        ->where('action', 'customer.note_recorded')
        ->where('object_id', (string) $customer->id)
        ->first();

    expect($log)->not->toBeNull();
});

it('AC-11.1 catatan layanan bersifat append-only', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.customers.notes.store', $customer), ['note' => 'Catatan awal']);

    $note = CustomerServiceNote::query()->sole();

    expect(fn () => $note->update(['note' => 'Diubah']))
        ->toThrow(LogicException::class);
});

it('AC-11.1 menolak catatan kosong', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.customers.notes.store', $customer), ['note' => ''])
        ->assertSessionHasErrors('note');

    expect(CustomerServiceNote::query()->count())->toBe(0);
});

it('AC-11.1 menolak catatan yang merujuk order pelanggan lain', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $otherOrder = Order::factory()->create(['customer_id' => $other->id]);

    $this->actingAs($admin)
        ->post(route('admin.customers.notes.store', $customer), [
            'note' => 'Catatan nyasar',
            'order_number' => $otherOrder->order_number,
        ])
        ->assertSessionHasErrors('order_number');

    expect(CustomerServiceNote::query()->count())->toBe(0);
});

it('AC-11.7 menolak admin membuka detail staf internal', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();

    $this->actingAs($admin)
        ->get(route('admin.customers.show', $owner))
        ->assertNotFound();
});

it('AC-11.7 pelanggan tidak bisa membuka halaman admin pelanggan', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('admin.customers.index'))
        ->assertForbidden();

    $this->actingAs($customer)
        ->get(route('admin.customers.show', $other))
        ->assertForbidden();
});

it('AC-11.7 pelanggan hanya melihat order miliknya sendiri', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    Order::factory()->create(['customer_id' => $customer->id, 'customer_name' => $customer->name]);
    $otherOrder = Order::factory()->create(['customer_id' => $other->id]);

    $response = $this->actingAs($customer)->get(route('orders.index'));

    $numbers = collect($response->viewData('page')['props']['orders'])->pluck('order_number');

    expect($numbers)->not->toContain($otherOrder->order_number);

    // Detail order pelanggan lain tidak boleh terlihat; sengaja 404 agar keberadaannya
    // tidak bocor (FSD 2.4).
    $this->actingAs($customer)
        ->get(route('orders.show', $otherOrder))
        ->assertNotFound();
});
 
it('memaginasi catatan layanan agar halaman detail tidak memuat seluruh riwayat', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();

    for ($n = 1; $n <= 27; $n++) {
        CustomerServiceNote::query()->create([
            'customer_id' => $customer->id,
            'author_id' => $admin->id,
            'note' => "Catatan $n",
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.customers.show', $customer))
        ->assertInertia(fn (Assert $page) => $page
            ->has('notes.data', 20)
            ->where('notes.total', 27)
            ->where('notes.last_page', 2)
        );

    $this->actingAs($admin)
        ->get(route('admin.customers.show', [$customer, 'notes_page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('notes.data', 7)
            ->where('notes.current_page', 2)
        );
});
