<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollService;
use Illuminate\Http\Request;

class PollController extends Controller
{
    public function __construct(private PollService $polls) {}

    public function index(Request $request)
    {
        $filters = [
            'category' => (int) $request->query('category') ?: null,
            'status' => array_key_exists((string) $request->query('status'), Poll::STATUSES) ? $request->query('status') : null,
            'q' => trim((string) $request->query('q')),
            'sort' => $request->query('sort') === 'responses' ? 'responses_count' : 'created_at',
            'dir' => $request->query('dir') === 'asc' ? 'asc' : 'desc',
        ];

        $list = Poll::with('category')->withCount('responses')
            ->when($filters['category'], fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['status'], fn ($q, $status) => $q->where('status', $status))
            ->when($filters['q'] !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
            ->orderBy($filters['sort'], $filters['dir'])->orderBy('id', $filters['dir'])
            ->paginate(10)->withQueryString();

        return view('admin.polls.index', [
            'polls' => $list, 'filters' => $filters, 'categories' => Category::orderBy('title')->get(),
        ]);
    }

    public function trash()
    {
        return view('admin.polls.trash', [
            'polls' => Poll::onlyTrashed()->with('category')->withCount('responses')->latest('deleted_at')->paginate(10),
        ]);
    }

    public function create()
    {
        return $this->form(new Poll, PollService::FULL);
    }

    public function store(PollRequest $request)
    {
        $poll = $this->polls->create($request->payload());

        return redirect()->route('admin.polls.show', $poll)->with('success', 'Опрос создан.');
    }

    public function show(Poll $poll)
    {
        return view('admin.polls.show', ['poll' => $poll->load('category', 'questions.options')]);
    }

    public function edit(Poll $poll)
    {
        return $this->form($poll->load('questions.options'), $this->polls->editLevel($poll));
    }

    public function update(PollRequest $request, Poll $poll)
    {
        $this->polls->update($poll, $request->payload());

        return redirect()->route('admin.polls.show', $poll)->with('success', 'Опрос сохранён.');
    }

    public function status(Request $request, Poll $poll)
    {
        $data = $request->validate(['status' => ['required', 'in:published,closed,draft']]);
        $this->polls->changeStatus($poll, $data['status']);

        return back()->with('success', 'Статус изменён.');
    }

    public function copy(Poll $poll)
    {
        $copy = $this->polls->copy($poll);

        return redirect()->route('admin.polls.edit', $copy)->with('success', 'Опрос скопирован.');
    }

    public function destroy(Poll $poll)
    {
        $poll->delete();

        return redirect()->route('admin.polls.index')->with('success', 'Опрос удалён.');
    }

    private function form(Poll $poll, string $level)
    {
        return view('admin.polls.form', [
            'poll' => $poll, 'level' => $level, 'categories' => Category::orderBy('title')->get(),
        ]);
    }
}
