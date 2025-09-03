<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth.basic');
    }

    /**
     * Show the admin dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $products = Product::latest()->take(100)->get();
        
        $stats = [
            'total' => Product::count(),
            'sent' => Product::withStatus('sent')->count(),
            'queued' => Product::withStatus('queued')->count(),
            'failed' => Product::withStatus('failed')->count(),
        ];
        
        return view('admin.index', compact('products', 'stats'));
    }

    /**
     * Show the health status.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function health()
    {
        $lastProcessed = Product::latest()->first();
        $lastSent = Product::sent()->latest('sent_at')->first();
        $queuedCount = Product::withStatus('queued')->count();
        $failedCount = Product::withStatus('failed')->count();
        
        $status = 'healthy';
        $issues = [];
        
        // Check for stale data
        if ($lastProcessed && $lastProcessed->created_at->diffInHours() > 24) {
            $status = 'warning';
            $issues[] = 'No new products in the last 24 hours';
        }
        
        // Check for sending issues
        if ($lastSent && $lastSent->sent_at->diffInHours() > 24 && $queuedCount > 0) {
            $status = 'warning';
            $issues[] = 'No products sent in the last 24 hours despite having queued items';
        }
        
        // Check for failures
        if ($failedCount > 10) {
            $status = 'warning';
            $issues[] = 'High number of failed items: ' . $failedCount;
        }
        
        return response()->json([
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'metrics' => [
                'total_products' => Product::count(),
                'products_sent' => Product::sent()->count(),
                'products_queued' => $queuedCount,
                'products_failed' => $failedCount,
                'last_processed_at' => $lastProcessed ? $lastProcessed->created_at->toIso8601String() : null,
                'last_sent_at' => $lastSent ? $lastSent->sent_at->toIso8601String() : null,
            ],
            'issues' => $issues,
        ]);
    }

    /**
     * Retry failed products.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function retryFailed(Request $request)
    {
        $count = Product::withStatus('failed')->update(['status' => 'queued']);
        
        return redirect()->route('admin.index')->with('success', "{$count} failed products have been queued for retry.");
    }
}