<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardMetricsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DashboardMetricsService $service): View
    {
        return view('dashboard', [
            'summary' => $service->summary(),
        ]);
    }
}
