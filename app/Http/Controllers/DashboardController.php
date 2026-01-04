<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. CHART DATA (Existing)
        $salesData = Transaction::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(total) as total_revenue')
        )
        ->where('created_at', '>=', Carbon::now()->subDays(7))
        ->groupBy('date')
        ->orderBy('date', 'ASC')
        ->get();

        $dates = $salesData->pluck('date');
        $revenues = $salesData->pluck('total_revenue');

        // 2. NEW: PRODUCT DATA (For the Table)
        // We get all products to show their stock
        $products = \App\Models\Product::all();

        $logs = \App\Models\ActivityLog::latest()->take(10)->get();

        return view('dashboard', compact('dates', 'revenues', 'products', 'logs'));
    }
}