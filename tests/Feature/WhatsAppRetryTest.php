<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\WhatsAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppRetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_sends_remain_retryable_only_for_the_active_number(): void
    {
        $this->seed();
        config(['services.whatsapp.owner_number' => '628000000001', 'services.whatsapp.max_retries' => 5]);
        Http::preventStrayRequests();
        Http::fake([
            '*/health' => Http::response(['whatsapp_connected' => true]),
            '*/send-wa' => Http::sequence()
                ->pushFailedConnection()
                ->push(['error' => 'private diagnostic'], 502)
                ->push(['status' => 'unknown'])
                ->push(['status' => 'already_sent']),
        ]);
        $this->postJson('/transactions', [
            'customer_name' => 'Uji', 'paid_amount' => 5000, 'payment_method' => 'cash',
            'idempotency_key' => 'test-whatsapp',
            'items' => [['id' => Product::where('slug', 'telur-ayam')->firstOrFail()->id, 'quantity' => 1]],
        ])->assertCreated();
        $current = WhatsAppNotification::sole();
        $this->assertSame('failed', $current->status);
        $old = $current->replicate();
        $old->recipient = '628000000002';
        $old->save();

        $this->actingAs(User::firstOrFail());
        $retry = route('admin.whatsapp.retry', $current);
        $this->post(route('admin.whatsapp.retry', $old))->assertSessionHasErrors('whatsapp');
        $this->post($retry)->assertSessionHasErrors('whatsapp')->assertSessionMissing('success');
        $this->get('/admin/whatsapp')->assertOk()->assertSee('Terhubung')->assertSee('Nomor lama')
            ->assertSee('Periksa terminal bot')->assertDontSee('private diagnostic')
            ->assertDontSee(route('admin.whatsapp.retry', $old))->assertSee($retry);
        $this->get('/admin/dashboard')->assertViewHas('failedNotifications', 1);
        $this->post($retry)->assertSessionHasErrors('whatsapp')->assertSessionMissing('success');
        $this->artisan('whatsapp:retry')->expectsOutput('Processed 1 notification(s).')->assertSuccessful();
        $this->assertSame('sent', $current->refresh()->status);
        $this->assertSame(4, $current->attempts);
        $this->assertNotNull($current->sent_at);
        $this->assertNull($current->error);
        $this->assertSame(1, $old->fresh()->attempts);
        $this->post($retry)->assertSessionHas('success');
        $this->get('/admin/dashboard')->assertViewHas('failedNotifications', 0);
        $this->get('/admin/whatsapp')->assertSee('Terkirim')->assertDontSee('Kirim ulang');
        $this->assertDatabaseCount('transactions', 1);
    }
}
