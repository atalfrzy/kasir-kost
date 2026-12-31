<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\WhatsAppNotification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public function queueAndSend(Transaction $transaction): WhatsAppNotification
    {
        $recipient = (string) config('services.whatsapp.owner_number');
        $notification = WhatsAppNotification::firstOrCreate(
            ['transaction_id' => $transaction->id, 'recipient' => $recipient],
            ['payload' => ['message' => $this->message($transaction)], 'status' => 'pending']
        );

        if ($notification->status === 'sent') return $notification;

        try {
            $response = Http::connectTimeout(2)->timeout((int) config('services.whatsapp.timeout', 12))
                ->withToken((string) config('services.whatsapp.webhook_token'))
                ->post(rtrim((string) config('services.whatsapp.url'), '/') . '/send-wa', [
                    'dedupe_key' => $transaction->invoice_no,
                    'to' => $recipient,
                    'message' => $notification->payload['message'],
                ]);
            $sent = $response->successful() && in_array($response->json('status'), ['sent', 'already_sent'], true);
            $error = $sent ? null : (WhatsAppNotification::ERRORS[$response->status()] ?? WhatsAppNotification::ERRORS['unknown']);
        } catch (ConnectionException) {
            $sent = false;
            $error = WhatsAppNotification::ERRORS['connection'];
        }

        // A delayed failure must never overwrite a concurrent successful retry.
        WhatsAppNotification::whereKey($notification->id)->where('status', '!=', 'sent')->update([
            'status' => $sent ? 'sent' : 'failed',
            'attempts' => DB::raw('attempts + 1'),
            'error' => $error,
            'sent_at' => $sent ? now() : null,
        ]);

        return $notification->fresh();
    }

    public function message(Transaction $transaction): string
    {
        $transaction->loadMissing('items');
        $lines = $transaction->items->map(fn ($item) => '- ' . $item->product_name . ' x ' . $item->quantity . ' = ' . rupiah($item->subtotal))->implode("\n");
        $stocks = $transaction->items->map(fn ($item) => '- ' . $item->product_name . ': ' . $item->stock_remaining . ' pcs')->implode("\n");

        return "🛒 *KANTIN NAV*\n━━━━━━━━━━━━━━━━━━\n\n*TRANSAKSI BARU*\n\nInvoice: {$transaction->invoice_no}\nNama: {$transaction->customer_name}\nKamar: " . ($transaction->room_number ?: '-') . "\nTanggal: " . $transaction->created_at->format('d/m/Y H:i') . "\n\n*Detail Pesanan*\n{$lines}\n\n━━━━━━━━━━━━━━━━━━\n\nTotal Belanja : " . rupiah($transaction->total) . "\nDibayarkan    : " . rupiah($transaction->paid_amount) . "\nKembalian     : " . rupiah($transaction->change_amount) . "\n\n*Ringkasan Keuangan*\nTotal Modal   : " . rupiah($transaction->total_cost) . "\nLaba Bersih   : " . rupiah($transaction->profit) . "\n\n*Sisa Stok*\n{$stocks}\n\n━━━━━━━━━━━━━━━━━━";
    }
}
