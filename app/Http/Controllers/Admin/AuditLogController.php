<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Models\AuditLog;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-audit-log');

        $filters = $request->validate([
            'event' => ['nullable', Rule::enum(AuditEvent::class)],
            'user' => ['nullable', 'integer'],
        ]);

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->when($filters['event'] ?? null, fn ($query, string $event) => $query->where('event', $event))
            ->when($filters['user'] ?? null, fn ($query, int|string $userId) => $query->where('user_id', $userId))
            ->latestFirst()
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'events' => AuditEvent::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }
}
