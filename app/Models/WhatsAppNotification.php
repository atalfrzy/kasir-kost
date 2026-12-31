<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppNotification extends Model
{
    use HasFactory;

    public const ERRORS = [
        401 => 'Token Laravel dan bot tidak cocok.',
        409 => 'Pesan sedang dikirim. Muat ulang halaman untuk memeriksa status.',
        422 => 'Periksa nomor tujuan dan isi notifikasi.',
        502 => 'Pengiriman ke WhatsApp gagal. Periksa terminal bot.',
        503 => 'WhatsApp belum terhubung atau tujuan belum diatur.',
        'connection' => 'Bot tidak merespons. Periksa koneksi dan status bot.',
        'unknown' => 'Bot belum mengonfirmasi pengiriman.',
    ];

    public function failureReason(): string
    {
        // Older rows contain raw HTTP errors, which can expose private configuration.
        return in_array($this->error, self::ERRORS, true) ? $this->error : self::ERRORS['unknown'];
    }

    protected $table = 'whatsapp_notifications';
    protected $fillable = ['transaction_id', 'recipient', 'payload', 'status', 'attempts', 'error', 'sent_at'];
    protected function casts(): array { return ['payload' => 'array', 'sent_at' => 'datetime', 'attempts' => 'integer']; }
    public function transaction() { return $this->belongsTo(Transaction::class); }

    public function scopeForCurrentOwner($query)
    {
        return $query->where('recipient', (string) config('services.whatsapp.owner_number'));
    }
}
