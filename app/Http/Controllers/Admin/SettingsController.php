<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Settings $settings): View
    {
        Gate::authorize('manage-settings');

        return view('admin.settings.edit', ['settings' => $settings->all()]);
    }

    public function update(UpdateSettingsRequest $request, Settings $settings, AuditLogger $audit): RedirectResponse
    {
        $changes = $settings->update($request->settings());

        if ($changes !== []) {
            $audit->record(AuditEvent::SettingsUpdated, properties: $changes);
        }

        return redirect()->route('admin.settings.edit')
            ->with('status', $changes === [] ? 'Nada mudou.' : 'Configurações salvas.');
    }
}
