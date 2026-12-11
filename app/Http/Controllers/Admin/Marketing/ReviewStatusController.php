<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Marketing\Models\Review;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReviewStatusController extends Controller
{
    public function update(Request $request, Review $review, AuditLogger $audit): RedirectResponse
    {
        $status = ReviewStatus::from($request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]])['status']);

        if ($status === ReviewStatus::Approved) {
            Gate::authorize('approve', $review);

            if (! $review->isAuthorized()) {
                return back()->withErrors(['status' => 'Só dá para aprovar com a autorização do aluno para publicar.']);
            }
        } else {
            Gate::authorize('update', $review);
        }

        $from = $review->status;
        $review->status = $status;
        $review->save();

        $audit->record(AuditEvent::ReviewStatusChanged, $review, ['from' => $from->value, 'to' => $status->value]);

        return back()->with('status', "Avaliação: {$status->label()}.");
    }
}
