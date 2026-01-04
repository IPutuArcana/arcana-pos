<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransactionController;
use App\Models\User;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// 1. LOGIN ROUTE (To get the API Token)
Route::post('/login', function (Request $request) {
    $user = User::where('email', $request->email)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    // Generate a secure token
    return response()->json([
        'token' => $user->createToken('API Token')->plainTextToken
    ]);
});

// 2. PROTECTED ROUTES (Requires Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    
    // The Transaction Logic (Now Secure)
    Route::post('/transaction', [TransactionController::class, 'store']);

    // Helper: Add Stock
    Route::post('/stock-in', function (Request $request) {
        // Simple Role Check (Authorization)
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Admins only'], 403);
        }
        
        return StockMovement::create([
            'product_id' => $request->product_id,
            'type' => 'in',
            'quantity' => $request->qty
        ]);
    });

    // Requirement: GET /api/reports (Mengambil data hasil rekapitulasi) 
    Route::get('/reports', function () {
        // Re-use the logic from your Dashboard
        $report = \App\Models\Transaction::selectRaw('DATE(created_at) as date, SUM(total) as revenue')
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->take(7)
            ->get();
        
        return response()->json($report);
    });
});

// Public Helper (Just for your testing speed)
Route::post('/products', function (Request $request) {
    return Product::create($request->all());
});