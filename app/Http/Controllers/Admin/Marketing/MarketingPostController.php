<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Support\ComplianceWords;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Models\Lead;
use App\Domain\Marketing\Enums\PostChannel;
use App\Domain\Marketing\Enums\PostStatus;
use App\Domain\Marketing\Models\MarketingPost;
use App\Http\Controllers\Admin\Metrics\MonthParameter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Marketing\MarketingPostRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Calendário de conteúdo do mês + de onde vieram os leads (para ver o que o conteúdo traz).
 */
class MarketingPostController extends Controller
{
    public function index(Request $request, ComplianceWords $compliance): View
    {
        Gate::authorize('viewAny', MarketingPost::class);

        $month = MonthParameter::from($request);
        $posts = MarketingPost::query()
            ->whereBetween('scheduled_on', [$month->startOfMonth(), $month->endOfMonth()])
            ->orderBy('scheduled_on')
            ->orderBy('id')
            ->get();

        $leadsBySource = Lead::query()
            ->selectRaw('source, COUNT(*) as total')
            ->whereBetween('created_at', [$month->startOfMonth(), $month->endOfMonth()])
            ->groupBy('source')
            ->toBase()
            ->pluck('total', 'source');

        return view('admin.marketing.index', [
            'month' => $month,
            'postsByDay' => $posts->groupBy(fn (MarketingPost $post): string => $post->scheduled_on->toDateString()),
            'statusCounts' => collect(PostStatus::cases())->mapWithKeys(fn (PostStatus $status): array => [$status->value => $posts->where('status', $status)->count()]),
            'alerts' => $posts->mapWithKeys(fn (MarketingPost $post): array => [$post->id => $compliance->foundIn($post->title.' '.$post->caption)]),
            'leadsBySource' => collect(LeadSource::cases())
                ->map(fn (LeadSource $source): array => ['label' => $source->label(), 'value' => (int) ($leadsBySource[$source->value] ?? 0)])
                ->sortByDesc('value')
                ->values(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', MarketingPost::class);

        $request->validate(['data' => ['nullable', 'date']]);
        $date = $request->date('data') ?? CarbonImmutable::today();

        return view('admin.marketing.form', $this->formData(new MarketingPost(['scheduled_on' => $date, 'status' => PostStatus::Idea, 'channel' => PostChannel::Reels]), []));
    }

    public function store(MarketingPostRequest $request, AuditLogger $audit): RedirectResponse
    {
        $post = MarketingPost::create([...$request->validated(), 'created_by' => $request->user()->id]);
        $audit->record(AuditEvent::PostSaved, $post, ['title' => $post->title]);

        return redirect()->route('admin.marketing.index', ['mes' => $post->scheduled_on->format('Y-m')])->with('status', 'Post adicionado ao calendário.');
    }

    public function edit(MarketingPost $post, ComplianceWords $compliance): View
    {
        Gate::authorize('update', $post);

        return view('admin.marketing.form', $this->formData($post, $compliance->foundIn($post->title.' '.$post->caption)));
    }

    public function update(MarketingPostRequest $request, MarketingPost $post, AuditLogger $audit): RedirectResponse
    {
        $post->update($request->validated());

        if ($post->wasChanged()) {
            $audit->record(AuditEvent::PostSaved, $post, $audit->changesOf($post));
        }

        return redirect()->route('admin.marketing.index', ['mes' => $post->scheduled_on->format('Y-m')])->with('status', 'Post atualizado.');
    }

    public function destroy(MarketingPost $post, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $audit->record(AuditEvent::PostDeleted, properties: ['title' => $post->title]);
        $post->delete();

        return redirect()->route('admin.marketing.index', ['mes' => $post->scheduled_on->format('Y-m')])->with('status', 'Post removido do calendário.');
    }

    /**
     * @param  list<string>  $alerts
     * @return array<string, mixed>
     */
    private function formData(MarketingPost $post, array $alerts): array
    {
        return ['post' => $post, 'alerts' => $alerts, 'channels' => PostChannel::cases(), 'statuses' => PostStatus::cases()];
    }
}
