<?php

use App\Models\User;
use App\Modules\Catalog\Domain\Product;
use App\Modules\Catalog\Domain\ProductMedia;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Story 2.2 — Admin SKU Varian dan Media (AC-2.8, SEC-08)

beforeEach(function () {
    Storage::fake('public');
});

it('stores a validated image with a random name on the public disk', function () {
    $user = User::factory()->admin()->create();
    $product = Product::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.media.store', $product), [
            'file' => UploadedFile::fake()->image('shirt.jpg', 300, 300),
            'alt_text' => 'Kemeja linen',
        ])
        ->assertRedirect();

    $media = ProductMedia::query()->sole();

    expect($media->product_id)->toBe($product->id)
        ->and($media->alt_text)->toBe('Kemeja linen')
        ->and($media->path)->toStartWith("catalog/products/{$product->id}/")
        ->and($media->path)->not->toContain('shirt')
        ->and($media->path)->toEndWith('.jpg');

    Storage::disk('public')->assertExists($media->path);
});

it('does not create media when the public disk fails to write the image', function () {
    $user = User::factory()->admin()->create();
    $product = Product::factory()->create();
    $disk = Mockery::mock(FilesystemAdapter::class);
    $disk->shouldReceive('put')->once()->andReturn(false);
    Storage::shouldReceive('disk')->with('public')->andReturn($disk);

    $this->actingAs($user)
        ->post(route('admin.media.store', $product), [
            'file' => UploadedFile::fake()->image('shirt.jpg', 300, 300),
        ])
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('product_media', 0);
});

it('rejects files that are not allowed images', function () {
    $user = User::factory()->admin()->create();
    $product = Product::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.media.store', $product), [
            'file' => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'),
        ])
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('product_media', 0);
});

it('reorders media by the submitted id sequence', function () {
    $user = User::factory()->admin()->create();
    $product = Product::factory()->create();
    $first = ProductMedia::factory()->for($product)->create(['sort_order' => 0]);
    $second = ProductMedia::factory()->for($product)->create(['sort_order' => 1]);
    $third = ProductMedia::factory()->for($product)->create(['sort_order' => 2]);

    $this->actingAs($user)
        ->patch(route('admin.media.reorder', $product), [
            'ids' => [$third->id, $first->id, $second->id],
        ])
        ->assertRedirect();

    expect($third->refresh()->sort_order)->toBe(0)
        ->and($first->refresh()->sort_order)->toBe(1)
        ->and($second->refresh()->sort_order)->toBe(2);
});

it('deletes the media row and its stored file', function () {
    $user = User::factory()->admin()->create();
    $media = ProductMedia::factory()->create();
    Storage::disk('public')->put($media->path, 'dummy');

    $this->actingAs($user)
        ->delete(route('admin.media.destroy', [$media->product, $media]))
        ->assertRedirect();

    $this->assertDatabaseMissing('product_media', ['id' => $media->id]);
    Storage::disk('public')->assertMissing($media->path);
});

it('rejects reordering media from another product', function () {
    $user = User::factory()->admin()->create();
    $product = Product::factory()->create();
    $foreign = ProductMedia::factory()->create();

    $this->actingAs($user)
        ->patch(route('admin.media.reorder', $product), ['ids' => [$foreign->id]])
        ->assertNotFound();
});
