<?php

namespace App\Http\Controllers\Admin\Site;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Marketing\Models\Review;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Site\UpdateSiteContentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * O que a landing puxa do painel. O visual e os textos fixos da página não mudam por aqui.
 */
class SiteContentController extends Controller
{
    public function edit(Settings $settings): View
    {
        Gate::authorize('manage-settings');

        return view('admin.site.edit', [
            'showResults' => (bool) $settings->get('site.show_results'),
            'showReviews' => (bool) $settings->get('site.show_reviews'),
            'whatsapp' => (string) $settings->get('company.whatsapp'),
            'approvedResults' => Result::query()->where('status', ResultStatus::Approved)->where('authorization', 'granted')->count(),
            'publishableReviews' => Review::query()->publishable()->count(),
        ]);
    }

    public function update(UpdateSiteContentRequest $request, Settings $settings, AuditLogger $audit): RedirectResponse
    {
        $changes = $settings->update($request->settings());

        if ($changes !== []) {
            $audit->record(AuditEvent::SettingsUpdated, properties: $changes);
        }

        return redirect()->route('admin.site.edit')->with('status', $changes === [] ? 'Nada mudou.' : 'Conteúdo do site atualizado.');
    }
}
