<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\StatsService;

class StatsController extends Controller
{
    public function __invoke(string $poll, StatsService $stats)
    {
        $model = Poll::find((int) $poll); // удалённые не находятся
        if (! $model) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        $data = $stats->forPoll($model);

        $questions = array_map(function (array $q) {
            $out = ['id' => $q['id'], 'type' => $q['type'], 'text' => $q['text'], 'answered' => $q['answered']];
            if (isset($q['options'])) {
                $out['options'] = $q['options'];
            }
            if ($q['type'] === 'scale') {
                $out += [
                    'average' => $q['average'],
                    'median' => $q['median'],
                    'distribution' => (object) $q['distribution'],
                ];
            }

            return $out;
        }, $data['questions']);

        return response()->json([
            'poll' => [
                'id' => $model->id, 'title' => $model->title, 'status' => $model->status,
                'responses_count' => $data['total'],
            ],
            'questions' => $questions,
        ], options: JSON_UNESCAPED_UNICODE);
    }
}
