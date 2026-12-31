<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'slug', 'category_id', 'image', 'cost_price', 'selling_price', 'stock', 'low_stock_threshold', 'is_active'];
    protected function casts(): array { return ['cost_price' => 'integer', 'selling_price' => 'integer', 'stock' => 'integer', 'low_stock_threshold' => 'integer', 'is_active' => 'boolean']; }
    public function category() { return $this->belongsTo(Category::class); }
    public function transactionItems() { return $this->hasMany(TransactionItem::class); }
    public function getIsLowStockAttribute(): bool { return $this->stock <= $this->low_stock_threshold; }
    public function getPriceAttribute(): int { return (int) $this->selling_price; }
    public function getImagePathAttribute(): string
    {
        if (! $this->image) {
            return 'images/products/default.svg';
        }

        if (filter_var($this->image, FILTER_VALIDATE_URL)) {
            return $this->image;
        }

        return str_starts_with($this->image, 'images/') ? $this->image : 'storage/'.$this->image;
    }
    public function getAccentAttribute(): string { return 'default'; }
}
