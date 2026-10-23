<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
   public function arsiparis()
    {
        $items = collect([1, 2, 3, 4, 5, 6, 7, 8, 9, 10]); 
        $perPage = 5;
        $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
    
        $currentItems = $items->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $surats = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentItems, 
            $items->count(), 
            $perPage, 
            $currentPage, 
            ['path' => request()->url()]
        );

    return view('arsiparis.dashboard', compact('surats'));
}
}
