<?php

namespace App\Features\Dashboard\Controllers;

use App\Features\Dashboard\Services\DashboardService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): Response
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m', 'regex:/^(20\d{2}|2100)-(0[1-9]|1[0-2])$/D']]);
        $month = $request->filled('month') ? $request->string('month')->toString() : today()->format('Y-m');

        return Inertia::render('dashboard', ['overview' => $dashboard->overview($request->user(), $month)]);
    }
}
