<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\ActivityLog;

class ProductObserver
{
    public function updated(Product $product)
    {
        // Check if price changed
        if ($product->isDirty('price')) {
            $oldPrice = $product->getOriginal('price');
            $newPrice = $product->price;

            ActivityLog::create([
                'user_id' => auth()->id() ?? 1, // Capture who did it
                'action' => 'UPDATE PRICE',
                'description' => "Changed price of {$product->name} from {$oldPrice} to {$newPrice}"
            ]);
        }
    }
}