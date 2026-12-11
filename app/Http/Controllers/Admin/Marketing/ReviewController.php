<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Core\Support\ComplianceWords;
use App\Domain\Marketing\Enums\ReviewSource;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Marketing\Models\Review;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Marketing\ReviewRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Avaliações/depoimentos. Aprovar exige autorização do aluno para publicar.
 */
class ReviewController extends Controller
{
    public function index(Request $request, ComplianceWords $compliance, Settings $settings): View
    {
        Gate::authorize('viewAny', Review::class);

        $filters = $request->validate(['status' => ['nullable', Rule::enum(ReviewStatus::class)]]);
        $reviews = Review::query()
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderByDesc('received_on')
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'filters' => $filters,
            'statuses' => ReviewStatus::cases(),
            'alerts' => $reviews->getCollection()->mapWithKeys(fn (Review $review): array => [$review->id => $compliance->foundIn($review->body)]),
            'average' => Review::query()->where('status', '!=', ReviewStatus::Hidden)->avg('rating'),
            'pendingCount' => Review::query()->where('status', ReviewStatus::Pending)->count(),
            'publishableCount' => Review::query()->publishable()->count(),
            'disclaimer' => $settings->get('compliance.testimonials_disclaimer'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Review::class);

        $student = $request->integer('aluno') > 0 ? Student::query()->find($request->integer('aluno')) : null;

        return view('admin.reviews.form', [
            'review' => new Review(['student_id' => $student?->id, 'author_name' => $student?->name, 'rating' => 5, 'received_on' => CarbonImmutable::today(), 'source' => ReviewSource::WhatsApp]),
            'students' => Student::query()->orderBy('name')->get(['id', 'name']),
            'alerts' => [],
        ]);
    }

    public function store(ReviewRequest $request, AuditLogger $audit): RedirectResponse
    {
        $review = new Review($request->safe()->except('authorized'));
        $review->authorized_at = $request->boolean('authorized') ? now() : null;
        $review->save();

        $audit->record(AuditEvent::ReviewSaved, $review, ['rating' => $review->rating, 'authorized' => $review->isAuthorized()]);

        return redirect()->route('admin.reviews.index')->with('status', 'Avaliação registrada.');
    }

    public function edit(Review $review, ComplianceWords $compliance): View
    {
        Gate::authorize('update', $review);

        return view('admin.reviews.form', [
            'review' => $review,
            'students' => Student::query()->orderBy('name')->get(['id', 'name']),
            'alerts' => $compliance->foundIn($review->body),
        ]);
    }

    public function update(ReviewRequest $request, Review $review, AuditLogger $audit): RedirectResponse
    {
        $review->fill($request->safe()->except('authorized'));

        if (! $request->boolean('authorized')) {
            $review->authorized_at = null;
        } elseif ($review->authorized_at === null) {
            $review->authorized_at = now();
        }

        // Sem autorização, não pode continuar aprovada para o site.
        if ($review->authorized_at === null && $review->status === ReviewStatus::Approved) {
            $review->status = ReviewStatus::Pending;
        }

        $review->save();

        if ($review->wasChanged()) {
            $audit->record(AuditEvent::ReviewSaved, $review, $audit->changesOf($review));
        }

        return redirect()->route('admin.reviews.index')->with('status', 'Avaliação atualizada.');
    }

    public function destroy(Review $review, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $review);

        $audit->record(AuditEvent::ReviewDeleted, properties: ['review_id' => $review->id]);
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('status', 'Avaliação excluída.');
    }
}
