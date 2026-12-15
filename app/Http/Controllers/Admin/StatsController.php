<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResponseFilterRequest;
use App\Models\Poll;
use App\Services\StatsService;
use Illuminate\Support\Arr;

class StatsController extends Controller
{
    public function __invoke(ResponseFilterRequest $request, Poll $poll, StatsService $stats)
    {
        $filters = Arr::only($request->validated(), ['link', 'from', 'to']);

        return view('admin.stats', [
            'poll' => $poll,
            'filters' => $filters,
            'links' => $poll->links()->withTrashed()->orderBy('title')->get(),
            'stats' => $stats->forPoll($poll, $filters),
        ]);
    }
}
