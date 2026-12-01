<?php

namespace App\Http\Controllers\Admin\Leads;

use App\Domain\Leads\Enums\LeadEventType;
use App\Domain\Leads\Models\Lead;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LeadNoteController extends Controller
{
    public function store(Request $request, Lead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $data = $request->validate([
            'type' => ['required', Rule::enum(LeadEventType::class)->only([LeadEventType::Note, LeadEventType::Contact])],
            'body' => ['required', 'string', 'max:1000'],
        ], attributes: ['body' => 'anotação']);

        $lead->events()->create([
            'type' => $data['type'],
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'occurred_at' => now(),
        ]);
        $lead->touch();

        return back()->with('status', 'Anotação registrada.');
    }
}
