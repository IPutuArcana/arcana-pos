<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\StockMovement;
use App\Models\ActivityLog; // We need to create this model later
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validate Input
        $request->validate([
            'cart' => 'required|array',
            'cart.*.id' => 'required|exists:products,id',
            'cart.*.qty' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction(); // Start Database Transaction (Safety)

            $totalAmount = 0;
            
            // Create Transaction Header
            $transaction = Transaction::create([
                'invoice_code' => 'INV-' . strtoupper(Str::random(10)),
                'user_id' => auth()->id() ?? 1, // Fallback to ID 1 for testing if not logged in
                'total' => 0, // We update this later
                'paid_amount' => $request->paid_amount ?? 0,
            ]);

            foreach ($request->cart as $item) {
                $product = Product::find($item['id']);
                
                // COMPLEX LOGIC: Check Dynamic Stock
                // We use the accessor we made: $product->current_stock
                if ($product->current_stock < $item['qty']) {
                    throw new \Exception("Stock for {$product->name} is insufficient! Available: {$product->current_stock}");
                }

                $subtotal = $product->price * $item['qty'];
                $totalAmount += $subtotal;

                // Create Detail
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'qty' => $item['qty'],
                    'subtotal' => $subtotal
                ]);

                // AUTOMATIC LOGIC: Reduce Stock
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'out',
                    'quantity' => $item['qty'],
                    'created_at' => now()
                ]);
            }

            // Update Total
            $transaction->update(['total' => $totalAmount]);

            // ACTIVITY LOGGER (Requirement)
            ActivityLog::create([
                'user_id' => auth()->id() ?? 1,
                'action' => 'CREATE TRANSACTION',
                'description' => "Created Invoice {$transaction->invoice_code} with Total: {$totalAmount}"
            ]);

            DB::commit(); // Save everything
            
            return response()->json(['message' => 'Transaction Success', 'invoice' => $transaction->invoice_code]);

        } catch (\Exception $e) {
            DB::rollBack(); // Undo everything if error
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    // Add this NEW function for the Frontend Form
    public function webStore(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $product = Product::find($request->product_id);

            // COMPLEX LOGIC: Dynamic Stock Check
            if ($product->current_stock < $request->qty) {
                // Return generic error to UI
                return back()->with('error', "Stock Insufficient! Only {$product->current_stock} left.");
            }

            // Calculate Totals
            $subtotal = $product->price * $request->qty;

            // Create Transaction Header
            $transaction = Transaction::create([
                'invoice_code' => 'INV-' . strtoupper(Str::random(6)),
                'user_id' => 1, // Hardcoded for simplicity in demo
                'total' => $subtotal,
                'paid_amount' => $subtotal,
            ]);

            // Create Detail
            TransactionDetail::create([
                'transaction_id' => $transaction->id,
                'product_id' => $product->id,
                'qty' => $request->qty,
                'subtotal' => $subtotal
            ]);

            // Record Movement (Reduce Stock)
            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => $request->qty
            ]);

            // Activity Log
            ActivityLog::create([
                'user_id' => 1,
                'action' => 'WEB SALE',
                'description' => "Sold {$request->qty} of {$product->name}"
            ]);

            DB::commit();

            return back()->with('success', 'Transaction Successful!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }
}