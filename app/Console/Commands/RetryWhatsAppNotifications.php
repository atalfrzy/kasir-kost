<?php

namespace App\Console\Commands;

use App\Models\WhatsAppNotification;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class RetryWhatsAppNotifications extends Command
{
    protected $signature = 'whatsapp:retry';
    protected $description = 'Retry WhatsApp notifications that failed';

    public function handle(WhatsAppService $service): int
    {
        $notifications = WhatsAppNotification::forCurrentOwner()
            ->whereIn('status', ['failed', 'pending'])
            ->where('attempts', '<', config('services.whatsapp.max_retries', 3))
            ->with('transaction.items')->limit(50)->get();
        foreach ($notifications as $notification) if ($notification->transaction) $service->queueAndSend($notification->transaction);
        $this->info("Processed {$notifications->count()} notification(s).");
        return self::SUCCESS;
    }
}
