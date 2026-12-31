<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppNotification;
use App\Services\WhatsAppService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class WhatsappController extends Controller
{
    public function index()
    {
        try {
            $response = Http::timeout(2)->get(rtrim(config('services.whatsapp.url'), '/').'/health');
            $connected = $response->successful() && $response->json('whatsapp_connected') === true;
        } catch (ConnectionException) {
            $connected = false;
        }

        return view('admin.whatsapp.index', [
            'notifications' => WhatsAppNotification::with('transaction')->latest('id')->paginate(15),
            'ownerNumber' => config('services.whatsapp.owner_number'),
            'connected' => $connected,
        ]);
    }

    public function retry(WhatsAppNotification $notification, WhatsAppService $service)
    {
        if (! $notification->transaction || $notification->recipient !== config('services.whatsapp.owner_number')) {
            return back()->withErrors(['whatsapp' => 'Riwayat nomor lama tidak dikirim ulang.']);
        }

        $result = $service->queueAndSend($notification->transaction->load('items'));
        if ($result->status !== 'sent') {
            return back()->withErrors(['whatsapp' => 'Pengiriman belum berhasil. Periksa keterangan pada baris invoice.']);
        }

        return back()->with('success', 'Notifikasi telah dikirim ke WhatsApp.');
    }
}
