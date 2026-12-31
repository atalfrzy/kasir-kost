<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_product_image_uses_public_disk_when_vercel_blob_is_not_configured(): void
    {
        Storage::fake('public');
        config(['services.vercel_blob.token' => null]);

        $category = Category::firstOrFail();
        $response = $this->actingAs(User::firstOrFail())->post(route('admin.products.store'), [
            'name' => 'Teh Manis',
            'category_id' => $category->id,
            'cost_price' => 1000,
            'selling_price' => 2000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('teh.jpg', 120, 120),
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $product = Product::where('name', 'Teh Manis')->firstOrFail();
        $this->assertStringStartsWith('products/', $product->image);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_product_image_is_uploaded_to_vercel_blob_when_token_exists(): void
    {
        $url = 'https://store123.public.blob.vercel-storage.com/products/teh.jpg';
        config(['services.vercel_blob.token' => 'vercel_blob_rw_store123_secret']);
        Http::preventStrayRequests();
        Http::fake(['https://vercel.com/api/blob/*' => Http::response(['url' => $url], 200)]);

        $category = Category::firstOrFail();
        $response = $this->actingAs(User::firstOrFail())->post(route('admin.products.store'), [
            'name' => 'Teh Blob',
            'category_id' => $category->id,
            'cost_price' => 1000,
            'selling_price' => 2000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('teh.jpg', 120, 120),
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $product = Product::where('name', 'Teh Blob')->firstOrFail();
        $this->assertSame($url, $product->image);
        $this->assertSame($url, $product->image_path);

        Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
            && str_starts_with($request->url(), 'https://vercel.com/api/blob/?pathname=products%2F')
            && $request->hasHeader('Authorization', 'Bearer vercel_blob_rw_store123_secret')
            && $request->hasHeader('x-vercel-blob-store-id', 'store123')
            && $request->hasHeader('x-vercel-blob-access', 'public')
            && $request->hasHeader('x-content-type', 'image/jpeg'));
    }

    public function test_cron_retry_endpoint_requires_the_configured_bearer_secret(): void
    {
        config(['services.cron.secret' => 'cron-test-secret']);

        $this->get('/cron/whatsapp-retry')->assertForbidden();
        $this->withHeader('Authorization', 'Bearer wrong-secret')->get('/cron/whatsapp-retry')->assertForbidden();
        $this->withHeader('Authorization', 'Bearer cron-test-secret')->get('/cron/whatsapp-retry')
            ->assertOk()
            ->assertSee('Processed 0 notification(s).');
    }
}
