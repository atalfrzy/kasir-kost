<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;
    protected $fillable = ['invoice_no', 'idempotency_key', 'customer_name', 'room_number', 'subtotal', 'total', 'total_cost', 'profit', 'paid_amount', 'change_amount', 'payment_method'];
    protected function casts(): array { return ['subtotal' => 'integer', 'total' => 'integer', 'total_cost' => 'integer', 'profit' => 'integer', 'paid_amount' => 'integer', 'change_amount' => 'integer']; }
    public function items() { return $this->hasMany(TransactionItem::class); }
    public function whatsappNotification() { return $this->hasOne(WhatsAppNotification::class); }
}
