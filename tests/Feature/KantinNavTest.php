<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class KantinNavTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response(['status' => 'sent'])]);
        $this->seed();
    }

    public function test_checkout_validates_payment_and_persists_profit_and_stock(): void
    {
        $product = Product::where('slug', 'indomie-ayam-geprek')->firstOrFail();
        $product->update(['cost_price' => 2800]);
        $response = $this->postJson(route('transactions.store'), ['customer_name' => 'Atta', 'room_number' => 'A03', 'paid_amount' => 1000, 'payment_method' => 'cash', 'idempotency_key' => 'test-invalid', 'items' => [['id' => $product->id, 'quantity' => 1]]]);
        $response->assertUnprocessable()->assertJsonValidationErrors('paid_amount');

        $total = $product->selling_price * 2; $cost = $product->cost_price * 2;
        $response = $this->postJson(route('transactions.store'), ['customer_name' => 'Atta', 'room_number' => 'A03', 'paid_amount' => $total + 3000, 'payment_method' => 'cash', 'idempotency_key' => 'test-success', 'items' => [['id' => $product->id, 'quantity' => 2]]]);
        $response->assertCreated()->assertJsonPath('transaction.total', $total)->assertJsonPath('transaction.change_amount', 3000);
        $this->assertDatabaseHas('transactions', ['customer_name' => 'Atta', 'total_cost' => $cost, 'profit' => $total - $cost]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => $product->stock - 2]);
        $this->postJson(route('transactions.store'), ['customer_name' => 'Atta', 'paid_amount' => $total + 3000, 'payment_method' => 'cash', 'idempotency_key' => 'test-success', 'items' => [['id' => $product->id, 'quantity' => 2]]])->assertOk();
        $this->assertSame(1, Transaction::where('idempotency_key', 'test-success')->count());
    }

    public function test_buyer_catalog_and_prices(): void
    {
        $prices = [
            'Indomie Ayam Geprek' => 3500,
            'Mie Sedaap Goreng' => 3500,
            'Mie Sedaap Kuah' => 3500,
            'Telur Ayam' => 2000,
            'Momogi' => 1500,
            'Chocolatos' => 1500,
            'Usus' => 2500,
            'Top Coffee' => 2500,
            'Good Day Cappuccino' => 2500,
            'Kopi Tubruk' => 2500,
            'Milo' => 3000,
        ];
        $this->assertEquals($prices, Product::where('is_active', true)->pluck('selling_price', 'name')->all());
        $page = $this->get('/')->assertOk()->assertDontSee('Isi tenaga')->assertDontSee('tanpa antre')
            ->assertDontSee('Jam operasional')->assertDontSee('Nasi Goreng')->assertDontSee('Air Mineral');
        foreach (Product::all() as $product) {
            $this->assertFileExists(public_path($product->image_path));
            $page->assertSee($product->name)->assertSee(asset($product->image_path));
        }
    }

    public function test_catalog_reseed_preserves_stock_and_admin_prices(): void
    {
        $egg = Product::where('slug', 'telur-ayam')->firstOrFail();
        $egg->update(['stock' => 9, 'selling_price' => 2200]);
        $this->seed();
        $this->assertDatabaseCount('products', 11);
        $this->assertDatabaseHas('products', ['id' => $egg->id, 'stock' => 9, 'selling_price' => 2200]);
        $this->actingAs(User::firstOrFail())->get('/admin/products')->assertOk()->assertSee('Telur Ayam');
    }

    public function test_owner_can_set_stock_and_cost_before_sale(): void
    {
        $egg = Product::where('slug', 'telur-ayam')->firstOrFail();
        $data = $egg->only('name', 'selling_price', 'category_id', 'low_stock_threshold', 'is_active');
        $this->actingAs(User::firstOrFail())
            ->put(route('admin.products.update', $egg), $data + ['stock' => 12, 'cost_price' => 1600])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('products', [
            'id' => $egg->id, 'stock' => 12, 'cost_price' => 1600, 'image' => $egg->image,
        ]);
        $this->postJson('/transactions', [
            'customer_name' => 'Pengujian', 'paid_amount' => 5000, 'payment_method' => 'cash',
            'idempotency_key' => 'test-telur', 'items' => [['id' => $egg->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonPath('transaction.total', 4000)
            ->assertJsonPath('transaction.change_amount', 1000);
        $this->assertDatabaseHas('transactions', ['profit' => 800, 'total_cost' => 3200]);
        $this->assertSame(10, $egg->fresh()->stock);
    }

    public function test_admin_authentication_protects_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.store'), ['email' => env('ADMIN_EMAIL'), 'password' => env('ADMIN_PASSWORD')])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_product_stock_cannot_go_negative(): void
    {
        $product = Product::firstOrFail();
        $this->postJson(route('transactions.store'), ['customer_name' => 'Test', 'paid_amount' => 100000, 'payment_method' => 'cash', 'idempotency_key' => 'too-many', 'items' => [['id' => $product->id, 'quantity' => $product->stock + 1]]])->assertUnprocessable();
        $this->assertSame($product->stock, $product->fresh()->stock);
    }

    public function test_admin_can_open_history_filter_past_months_and_view_an_invoice(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 31));
        $this->actingAs(User::firstOrFail());
        $this->get('/admin/transactions')->assertOk()->assertSee('Tidak ada transaksi.')
            ->assertSeeInOrder(['Januari', 'Februari', 'Maret', 'Desember']);

        $this->travelTo(now()->setDate(2024, 2, 29));
        $this->postJson('/transactions', [
            'customer_name' => 'Pembeli uji', 'paid_amount' => 5000, 'payment_method' => 'cash',
            'idempotency_key' => 'test-riwayat',
            'items' => [['id' => Product::where('slug', 'telur-ayam')->firstOrFail()->id, 'quantity' => 2]],
        ])->assertCreated();
        $this->travelTo(now()->setDate(2026, 12, 31));

        $sale = Transaction::sole();
        $detail = route('admin.transactions.show', $sale);
        $this->get('/admin/transactions')->assertOk()->assertSee($detail)->assertSee($sale->invoice_no);
        $this->get('/admin/transactions?month=2&year=2024')->assertOk()->assertSee($sale->invoice_no);
        $this->get('/admin/transactions?date=2024-02-29')->assertOk()->assertSee($sale->invoice_no);
        $this->get('/admin/transactions?month=3&year=2024')->assertOk()->assertDontSee($sale->invoice_no);
        $this->get($detail)->assertOk()->assertSee($sale->invoice_no)->assertSee('Telur Ayam')->assertSee('Rp4.000');
    }

    public function test_admin_sees_the_configured_whatsapp_recipient_and_connection_state(): void
    {
        config(['services.whatsapp.owner_number' => '628000000001']);
        $this->actingAs(User::firstOrFail())->get('/admin/whatsapp')
            ->assertOk()->assertSee('628000000001')->assertSee('Belum terhubung');
    }

    public function test_dashboard_periods_align_totals_chart_and_product_ranking(): void
    {
        $egg = Product::where('slug', 'telur-ayam')->firstOrFail();
        $egg->update(['cost_price' => 2300, 'stock' => 12]);
        $this->actingAs(User::firstOrFail());
        foreach ([2 => 3, 12 => 2, 15 => 1] as $day => $qty) {
            $this->travelTo(now()->setDate(2026, 12, $day)->setTime(22, 10));
            $this->postJson('/transactions', [
                'customer_name' => 'Tes', 'paid_amount' => 20000, 'payment_method' => 'cash',
                'idempotency_key' => 'dashboard-'.$day,
                'items' => [['id' => $egg->id, 'quantity' => $qty]],
            ])->assertCreated();
        }
        foreach (['today' => 1, 'week' => 3, 'month' => 6] as $period => $units) {
            $response = $this->get('/admin/dashboard?period='.$period)->assertOk()->assertSee('Telur Ayam')
                ->assertViewHas('productSold', $units);
            $chart = $response->viewData('chart');
            $this->assertEquals($units * 2000, $chart->sum('revenue'));
            $this->assertEquals(-300 * $units, $chart->sum('profit'));
            $this->assertEquals(2000, $chart->last()['revenue']);
            $this->assertEquals($units, $response->viewData('bestSellers')->sole()->units);
            $this->assertEquals($chart->sum('profit'), $response->viewData('summary')->profit);
        }
    }

    public function test_authenticated_report_export_returns_xlsx(): void
    {
        $this->actingAs(User::firstOrFail());
        $response = $this->post(route('admin.reports.export'), []);
        $download = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $download);
        $this->assertStringContainsString('attachment', strtolower($download->headers->get('content-disposition', '')));
        $this->assertStringContainsString('spreadsheetml', strtolower($download->headers->get('content-type', '')));
    }
}
