<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Core\Support\ComplianceWords;
use App\Domain\Marketing\Enums\ReviewSource;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Marketing\Models\Review;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Marketing\ReviewRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Avaliações/depoimentos. Aprovar exige autorização do aluno para publicar.
 * O depoimento é montado como conversa (mensagens do aluno e do Davi, texto ou foto).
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

    public function store(ReviewRequest $request, PrivatePhoto $photos, AuditLogger $audit): RedirectResponse
    {
        $review = new Review($request->safe()->except(['authorized', 'messages']));
        $review->messages = $this->conversation($request, $photos);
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

    public function update(ReviewRequest $request, Review $review, PrivatePhoto $photos, AuditLogger $audit): RedirectResponse
    {
        $oldPhotos = $review->photoPaths();
        $review->fill($request->safe()->except(['authorized', 'messages']));
        $review->messages = $this->conversation($request, $photos);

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

        // Fotos tiradas da conversa saem do disco (com a cópia leve do site).
        $removed = array_values(array_diff($oldPhotos, $review->photoPaths()));
        Storage::disk(Result::DISK)->delete([...$removed, ...array_map(PrivatePhoto::siteVariantPath(...), $removed)]);

        if ($review->wasChanged()) {
            $audit->record(AuditEvent::ReviewSaved, $review, $audit->changesOf($review));
        }

        return redirect()->route('admin.reviews.index')->with('status', 'Avaliação atualizada.');
    }

    /**
     * Foto de uma mensagem da conversa — só para quem está logado no painel.
     */
    public function photo(Review $review, int $index): StreamedResponse
    {
        Gate::authorize('view', $review);

        $path = $review->photoAt($index);
        abort_if($path === null || ! Storage::disk(Result::DISK)->exists($path), 404);

        return Storage::disk(Result::DISK)->response($path, headers: [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Disposition' => 'inline',
        ]);
    }

    public function destroy(Review $review, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $review);

        $audit->record(AuditEvent::ReviewDeleted, properties: ['review_id' => $review->id]);
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('status', 'Avaliação excluída.');
    }

    /**
     * Monta a conversa na ordem do formulário. Foto nova é guardada no disco privado (sem EXIF);
     * foto que já existia continua com o mesmo arquivo (a validação garante que ela é desta avaliação).
     *
     * @return list<array{from: string, type: string, text?: string, photo?: string}>
     */
    private function conversation(ReviewRequest $request, PrivatePhoto $photos): array
    {
        $messages = [];

        foreach ((array) $request->input('messages', []) as $index => $message) {
            $entry = ['from' => $message['from'], 'type' => $message['type']];

            if ($message['type'] === Review::TYPE_TEXT) {
                $entry['text'] = trim((string) $message['text']);
            } else {
                $entry['photo'] = $request->hasFile("messages.{$index}.photo")
                    ? $photos->store($request->file("messages.{$index}.photo"), 'reviews')
                    : (string) $message['keep'];
            }

            $messages[] = $entry;
        }

        return $messages;
    }
}
