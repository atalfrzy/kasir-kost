<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    use HasFactory;
    protected $fillable = ['transaction_id', 'product_id', 'product_name', 'cost_price', 'selling_price', 'quantity', 'subtotal', 'profit', 'stock_remaining'];
    protected function casts(): array { return ['cost_price' => 'integer', 'selling_price' => 'integer', 'quantity' => 'integer', 'subtotal' => 'integer', 'profit' => 'integer', 'stock_remaining' => 'integer']; }
    public function transaction() { return $this->belongsTo(Transaction::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
