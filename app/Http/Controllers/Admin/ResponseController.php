<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResponseFilterRequest;
use App\Models\Poll;
use App\Models\Response;
use App\Services\CsvExporter;

class ResponseController extends Controller
{
    public function index(ResponseFilterRequest $request, Poll $poll)
    {
        return view('admin.responses.index', [
            'poll' => $poll->load('questions'),
            'links' => $poll->links()->withTrashed()->orderBy('title')->get(),
            'filters' => $request->validated(),
            'responses' => $poll->responses()->filter($request->validated())
                ->with(['link', 'answers.options'])
                ->latest('submitted_at')->latest('id')
                ->paginate(20)->withQueryString(),
        ]);
    }

    public function export(ResponseFilterRequest $request, Poll $poll, CsvExporter $exporter)
    {
        $filters = $request->validated();

        return response()->streamDownload(
            fn () => $exporter->stream($poll, $filters),
            "poll-{$poll->id}-responses.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function exclude(Poll $poll, Response $response)
    {
        $response->is_excluded = ! $response->is_excluded;
        $response->save();

        return back()->with('success', $response->is_excluded ? 'Прохождение исключено.' : 'Прохождение возвращено.');
    }
}
