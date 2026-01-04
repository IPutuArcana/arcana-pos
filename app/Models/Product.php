<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;
    
    // Allow mass assignment
    protected $guarded = [];

    // Relationship: One Product has many Stock Movements
    public function movements() {
        return $this->hasMany(StockMovement::class);
    }

    // COMPLEX LOGIC: Calculate Stock Dynamically
    // We access this using $product->current_stock
    public function getCurrentStockAttribute() {
        $in = $this->movements()->where('type', 'in')->sum('quantity');
        $out = $this->movements()->where('type', 'out')->sum('quantity');
        
        return $in - $out;
    }
}