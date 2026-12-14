<?php

namespace App\Http\Controllers;

use App\Services\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard (RF20): o admin vê o resumo da AgroRent; o cliente vê os seus alugueres.
 * As views são do tema (Miguel); os números vêm do DashboardStats.
 */
class DashboardController extends Controller
{
    public function index(Request $request, DashboardStats $stats): View
    {
        if ($request->user()->isAdmin()) {
            return view('dashboard.admin', [
                'machinesByStatus' => $stats->machinesByStatus(),
                'activeRentalsCount' => $stats->activeRentalsCount(),
                'pendingRentalsCount' => $stats->pendingRentalsCount(),
                'overdueRentals' => $stats->overdueRentals(),
                'topMachines' => $stats->topMachines(),
                'revenue' => $stats->revenue(),
                'revenueByMonth' => $stats->revenueByMonth(),
            ]);
        }

        // active, pending, past
        return view('dashboard.cliente', $stats->forClient($request->user()));
    }
}
