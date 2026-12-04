<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StatusRequest;
use App\Http\Requests\Admin\StorePollRequest;
use App\Http\Requests\Admin\UpdatePollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollEditGuard;
use App\Services\PollService;
use App\Support\Tz;
use Illuminate\Http\Request;

class PollController extends Controller
{
    public function __construct(private PollService $polls)
    {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Poll::class);

        $sort = in_array($request->query('sort'), ['created_at', 'responses_count'], true) ? $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $filters = $request->only(['category_id', 'status', 'q']);

        $polls = Poll::query()
            ->filter($filters)
            ->with('category')
            ->withCount('responses')
            ->orderBy($sort, $dir)->orderBy('id', $dir)
            ->paginate(10)
            ->withQueryString(); // фильтры сохраняются при переходе по страницам

        return view('admin.polls.index', [
            'polls' => $polls,
            'categories' => Category::orderBy('title')->get(),
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function trashed()
    {
        $this->authorize('viewAny', Poll::class);

        $polls = Poll::onlyTrashed()->with('category')->withCount('responses')->orderByDesc('deleted_at')->paginate(10);

        return view('admin.polls.trashed', compact('polls'));
    }

    public function create()
    {
        $this->authorize('create', Poll::class);

        return view('admin.polls.form', $this->formData(null, 'draft'));
    }

    public function store(StorePollRequest $request)
    {
        $poll = $this->polls->create($request->payload());

        return redirect()->route('admin.polls.edit', $poll)->with('success', 'Опрос создан (черновик).');
    }

    public function edit(Poll $poll)
    {
        $this->authorize('update', $poll);

        return view('admin.polls.form', $this->formData($poll, PollEditGuard::mode($poll)));
    }

    public function update(UpdatePollRequest $request, Poll $poll)
    {
        $this->polls->update($poll, $request->payload(), $request->mode());

        return redirect()->route('admin.polls.edit', $poll)->with('success', 'Опрос сохранён.');
    }

    public function status(StatusRequest $request, Poll $poll)
    {
        $this->polls->changeStatus($poll, $request->validated('status'));

        return back()->with('success', 'Статус опроса изменён: '.$poll->statusLabel().'.');
    }

    public function copy(Poll $poll)
    {
        $this->authorize('create', Poll::class);
        $copy = $this->polls->copy($poll);

        return redirect()->route('admin.polls.edit', $copy)->with('success', 'Опрос скопирован.');
    }

    public function destroy(Poll $poll)
    {
        $this->authorize('delete', $poll);
        $this->polls->delete($poll);

        return redirect()->route('admin.polls.index')->with('success', 'Опрос удалён.');
    }

    private function formData(?Poll $poll, string $mode): array
    {
        $questions = [];
        if ($poll) {
            $poll->load('questions.options');
            foreach ($poll->questions as $q) {
                $questions[] = [
                    'id' => $q->id, 'type' => $q->type, 'text' => $q->text,
                    'is_required' => $q->is_required,
                    'min_choices' => $q->min_choices, 'max_choices' => $q->max_choices, 'scale_max' => $q->scale_max,
                    'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
                ];
            }
        }

        // При ошибке валидации форма восстанавливается из введённых данных (в т.ч. динамические вопросы).
        $old = old('questions');
        if (is_array($old)) {
            $questions = array_values(array_map(function ($q) {
                $q['is_required'] = ! array_key_exists('is_required', $q) || (bool) $q['is_required'];
                $q['options'] = array_values($q['options'] ?? []);

                return $q;
            }, $old));
        }

        return [
            'poll' => $poll,
            'mode' => $mode,
            'categories' => Category::orderBy('title')->get(),
            'questions' => $questions,
            'startsAt' => old('starts_at', $poll ? Tz::input($poll->starts_at) : ''),
            'endsAt' => old('ends_at', $poll ? Tz::input($poll->ends_at) : ''),
        ];
    }
}
