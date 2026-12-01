<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Core\Models\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Visão geral. Na Fase 1 só mostra boas-vindas e atividade recente;
 * os KPIs do mês entram na Fase 2 (Leads & Métricas).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $recentActivity = $request->user()->can('view-audit-log')
            ? AuditLog::query()->with('user:id,name')->latestFirst()->limit(6)->get()
            : collect();

        return view('admin.dashboard', [
            'recentActivity' => $recentActivity,
        ]);
    }
}
