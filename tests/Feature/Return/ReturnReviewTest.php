<?php

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Return\Actions\ApplyReturnTransition;
use App\Modules\Return\Actions\ReplyReturnInformation;
use App\Modules\Return\Domain\Events\ReturnApproved;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnStatus;
use App\Modules\Return\Domain\ReturnTransition;
use App\Modules\Return\Jobs\ExpirePendingReturns;
use Carbon\CarbonImmutable;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ReturnFixtures;

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->withoutVite();
    Storage::fake('private');
    $this->customer = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->order = ReturnFixtures::delivered($this->customer);
    $this->actingAs($this->customer)->post(route('returns.store', $this->order->order_number), [
        ...ReturnFixtures::submission($this->order),
        'photos' => [UploadedFile::fake()->image('fixture.jpg')],
    ])->assertSessionHasNoErrors();
    $this->case = ReturnCase::query()->sole();
});

it('AC-12.3 and AC-12.10 requests information with an explicit WIB deadline then accepts a private response', function () {
    $deadline = CarbonImmutable::now('Asia/Jakarta')->addDay()->startOfMinute();
    $this->actingAs($this->admin)->post(route('admin.returns.decision', $this->case), [
        'confirmed' => true, 'action' => 'need_information', 'reason' => 'Tunjukkan jahitan secara dekat',
        'deadline' => $deadline->format('Y-m-d\TH:i'),
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($this->case->refresh()->status)->toBe(ReturnStatus::NeedInformation)
        ->and($this->case->response_due_at->equalTo($deadline))->toBeTrue();
    $this->assertDatabaseHas('activity_logs', ['action' => 'return.transition', 'object_id' => (string) $this->case->id, 'reason' => 'Tunjukkan jahitan secara dekat']);
    $this->actingAs($this->customer)->get(route('returns.show', $this->case))->assertInertia(fn (Assert $page) => $page
        ->component('storefront/return/show')->where('return_case.actions.reply', true));
    $this->post(route('returns.reply', $this->case), [])->assertSessionHasErrors('photos');
    $this->post(route('returns.reply', $this->case), [
        'reason' => 'Detail jahitan', 'photos' => [UploadedFile::fake()->image('detail.jpg')],
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($this->case->refresh()->status)->toBe(ReturnStatus::Submitted)
        ->and($this->case->response_due_at)->toBeNull()->and($this->case->evidence()->count())->toBe(2);
    $this->assertDatabaseHas('return_status_histories', ['return_id' => $this->case->id, 'transition' => 'T-R03', 'reason' => 'Detail jahitan']);
    expect(Storage::disk('private')->allFiles())->toHaveCount(2);
});

it('AC-12.3 requires reason confirmation resolution and explicit future deadlines without changing state', function () {
    $this->actingAs($this->admin);
    foreach ([
        ['action' => 'reject', 'reason' => 'tidak sesuai'],
        ['confirmed' => true, 'action' => 'reject', 'reason' => '   '],
        ['confirmed' => true, 'action' => 'need_information', 'reason' => 'Bukti kurang'],
        ['confirmed' => true, 'action' => 'approve', 'resolution' => 'refund', 'requires_physical_return' => true, 'deadline' => now()->subDay()->toIso8601String()],
        ['confirmed' => true, 'action' => 'approve', 'resolution' => 'gift', 'requires_physical_return' => false],
        ['confirmed' => true, 'action' => 'complete', 'resolution_reference' => 'FORGED'],
    ] as $invalid) {
        $this->post(route('admin.returns.decision', $this->case), $invalid)->assertSessionHasErrors();
        expect($this->case->refresh()->status)->toBe(ReturnStatus::Submitted);
    }
    expect($this->case->history()->count())->toBe(1);
});

it('AC-12.3 rejects with a recorded reason and prevents repeated or conflicting decisions', function () {
    $this->actingAs($this->admin)->post(route('admin.returns.decision', $this->case), [
        'confirmed' => true, 'action' => 'reject', 'reason' => 'Tidak memenuhi kondisi eligible',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($this->case->refresh()->status)->toBe(ReturnStatus::Rejected)->and($this->case->resolution)->toBe('rejected');
    $this->post(route('admin.returns.decision', $this->case), [
        'confirmed' => true, 'action' => 'approve', 'resolution' => 'replacement', 'requires_physical_return' => false,
    ])->assertSessionHasErrors('status');
    expect($this->case->history()->count())->toBe(2);
});

it('AC-12.7 covers every invalid edge in the FSD transition matrix without mutating history', function () {
    $action = app(ApplyReturnTransition::class);
    foreach (ReturnTransition::cases() as $transition) {
        foreach (ReturnStatus::cases() as $status) {
            if (in_array($status, $transition->fromStatuses(), true)) {
                continue;
            }
            $case = ReturnCase::factory()->create(['status' => $status, 'customer_id' => $this->customer->id]);
            $actor = match ($transition->actorKind()) {
                'customer' => $this->customer, 'system' => null, default => $this->admin,
            };
            expect(fn () => $action->handle($case->id, $transition, $actor))->toThrow(ValidationException::class);
            expect($case->refresh()->status)->toBe($status)->and($case->history()->count())->toBe(0);
        }
    }
});

it('AC-12.7 records approved ship-back and receipt without restocking and rejects cancellation after shipment', function () {
    $this->actingAs($this->admin)->post(route('admin.returns.decision', $this->case), [
        'confirmed' => true, 'action' => 'approve', 'resolution' => 'replacement',
        'requires_physical_return' => true, 'deadline' => now()->addDay()->toIso8601String(),
        'inspection_result' => 'resellable', 'resolution_completed_at' => now(), 'resolution_reference' => 'FORGED',
    ])->assertSessionHasNoErrors();
    expect($this->case->refresh()->status)->toBe(ReturnStatus::Approved)
        ->and($this->case->inspection_result)->toBeNull()->and($this->case->resolution_reference)->toBeNull();
    $this->actingAs($this->customer)->post(route('returns.ship-back', $this->case), ['confirmed' => true, 'awb' => 'RET-FIXTURE-001'])->assertSessionHasNoErrors();
    $this->post(route('returns.cancel', $this->case), ['confirmed' => true])->assertSessionHasErrors('status');
    $this->actingAs($this->admin)->post(route('admin.returns.receive', $this->case), ['confirmed' => true])->assertSessionHasNoErrors();
    expect($this->case->refresh()->status)->toBe(ReturnStatus::Received);
    $this->assertDatabaseCount('stock_movements', 0);
    $this->assertDatabaseCount('return_inspections', 0);
    $this->post(route('admin.returns.receive', $this->case), ['confirmed' => true])->assertSessionHasErrors('status');
});

it('AC-12.7 allows customer cancellation before ship-back but never completes an unexecuted resolution', function () {
    $transitions = app(ApplyReturnTransition::class);
    $transitions->handle($this->case->id, ReturnTransition::Approve, $this->admin, ['resolution' => 'replacement', 'requires_physical_return' => false]);
    expect(fn () => $transitions->handle($this->case->id, ReturnTransition::CompleteWithoutPhysicalReturn, $this->admin))
        ->toThrow(ValidationException::class);
    $this->actingAs($this->customer)->post(route('returns.ship-back', $this->case), ['confirmed' => true, 'awb' => 'UNEXPECTED'])
        ->assertSessionHasErrors('awb');
    $this->post(route('returns.cancel', $this->case), ['confirmed' => true])->assertSessionHasNoErrors();
    expect($this->case->refresh()->status)->toBe(ReturnStatus::Cancelled);
});

it('AC-12.7 expires only due information or physical shipments idempotently and rejects late input before the job runs', function () {
    $transitions = app(ApplyReturnTransition::class);
    $transitions->handle($this->case->id, ReturnTransition::RequestInformation, $this->admin, [
        'reason' => 'Bukti kurang', 'deadline' => now()->addHour()->toIso8601String(),
    ]);
    $physical = ReturnCase::factory()->create();
    $transitions->handle($physical->id, ReturnTransition::Approve, $this->admin, [
        'resolution' => 'replacement', 'requires_physical_return' => true, 'deadline' => now()->addHour()->toIso8601String(),
    ]);
    $nonPhysical = ReturnCase::factory()->create();
    $transitions->handle($nonPhysical->id, ReturnTransition::Approve, $this->admin, ['resolution' => 'replacement', 'requires_physical_return' => false]);
    app(ExpirePendingReturns::class)->handle($transitions);
    expect($this->case->refresh()->status)->toBe(ReturnStatus::NeedInformation);
    $this->travel(1)->hours();
    $this->actingAs($this->customer)->post(route('returns.reply', $this->case), ['reason' => 'Terlambat'])->assertSessionHasErrors('status');
    app(ExpirePendingReturns::class)->handle($transitions);
    app(ExpirePendingReturns::class)->handle($transitions);
    expect($this->case->refresh()->status)->toBe(ReturnStatus::Expired)
        ->and($physical->refresh()->status)->toBe(ReturnStatus::Expired)
        ->and($nonPhysical->refresh()->status)->toBe(ReturnStatus::Approved);
    expect($this->case->history()->where('transition', 'T-R04')->count())->toBe(1)
        ->and($physical->history()->where('transition', 'T-R12')->count())->toBe(1);
});

it('AC-12.9 scopes customer pages and commands while staff can filter all returns', function () {
    $other = ReturnCase::factory()->create(['status' => ReturnStatus::Rejected]);
    $this->actingAs($this->customer)->get(route('returns.index'))->assertInertia(fn (Assert $page) => $page
        ->component('storefront/return/index')->has('returns.data', 1)->where('returns.data.0.return_number', $this->case->return_number));
    $this->get(route('returns.show', $other))->assertNotFound();
    foreach (['returns.reply', 'returns.cancel', 'returns.ship-back'] as $route) {
        $this->post(route($route, $other), ['confirmed' => true])->assertNotFound();
    }
    $this->get(route('admin.returns.index'))->assertForbidden();
    $this->post(route('admin.returns.decision', $this->case), ['confirmed' => true, 'action' => 'reject', 'reason' => 'FORGED'])->assertForbidden();
    expect(fn () => app(ApplyReturnTransition::class)->handle($this->case->id, ReturnTransition::Reject, $this->customer, ['reason' => 'FORGED']))
        ->toThrow(AuthorizationException::class);
    $this->actingAs($this->admin)->get(route('admin.returns.index', ['status' => 'rejected']))->assertInertia(fn (Assert $page) => $page
        ->component('admin/return/index')->where('filters.status', 'rejected')->has('returns.data', 1)
        ->where('returns.data.0.return_number', $other->return_number));
    $this->get(route('admin.returns.show', $this->case))->assertInertia(fn (Assert $page) => $page
        ->component('admin/return/show')->where('return_case.actions.review', true)->missing('return_case.customer_id'));
});

it('AC-12.10 rolls back status history and new evidence when audit persistence fails', function () {
    app(ApplyReturnTransition::class)->handle($this->case->id, ReturnTransition::RequestInformation, $this->admin, [
        'reason' => 'Bukti kurang', 'deadline' => now()->addHour()->toIso8601String(),
    ]);
    $audit = Mockery::mock(AuditLog::class);
    $audit->shouldReceive('record')->once()->andThrow(new RuntimeException('Fixture audit failure'));
    app()->instance(AuditLog::class, $audit);
    expect(fn () => app(ReplyReturnInformation::class)->handle($this->customer, $this->case->id, 'Detail', [UploadedFile::fake()->image('detail.jpg')]))
        ->toThrow(RuntimeException::class);
    expect($this->case->refresh()->status)->toBe(ReturnStatus::NeedInformation)
        ->and($this->case->evidence()->count())->toBe(1)->and($this->case->history()->count())->toBe(2);
    expect(Storage::disk('private')->allFiles())->toHaveCount(1);
});

it('AC-12.3 dispatches the real ReturnApproved event only after commit and never on a duplicate decision', function () {
    $seen = [];
    Event::listen(ReturnApproved::class, function (ReturnApproved $event) use (&$seen): void {
        $seen[] = $event;
    });
    // RefreshDatabase mengabaikan transaksi pembungkus test untuk afterCommit;
    // transaksi aplikasi tambahan ini membuktikan batas commit/rollback nyata.
    DB::beginTransaction();
    $this->actingAs($this->admin)->post(route('admin.returns.decision', $this->case), [
        'confirmed' => true, 'action' => 'approve', 'resolution' => 'replacement', 'requires_physical_return' => false,
    ])->assertSessionHasNoErrors();
    expect($seen)->toBe([]);
    DB::commit();
    expect($seen)->toHaveCount(1)->and($seen[0]->returnId)->toBe($this->case->id)->and($seen[0]->resolution)->toBe('replacement');
    $this->post(route('admin.returns.decision', $this->case), [
        'confirmed' => true, 'action' => 'approve', 'resolution' => 'replacement', 'requires_physical_return' => false,
    ])->assertSessionHasErrors('status');
    expect($seen)->toHaveCount(1);
    $other = ReturnCase::factory()->create();
    DB::beginTransaction();
    app(ApplyReturnTransition::class)->handle($other->id, ReturnTransition::Approve, $this->admin, [
        'resolution' => 'replacement', 'requires_physical_return' => false,
    ]);
    DB::rollBack();
    expect($seen)->toHaveCount(1)->and($other->refresh()->status)->toBe(ReturnStatus::Submitted);
});
