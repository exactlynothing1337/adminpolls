<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Response;
use Illuminate\Support\Facades\DB;

/**
 * Статистика считается в SQL фиксированным числом запросов,
 * не зависящим от количества вопросов и ответов.
 */
class StatsService
{
    public function forPoll(Poll $poll, array $filters = []): array
    {
        $responses = fn () => Response::query()
            ->where('responses.poll_id', $poll->id)
            ->where('responses.is_excluded', false)
            ->filter($filters);
        $answers = fn () => $responses()->toBase()->join('answers', 'answers.response_id', '=', 'responses.id');

        $poll->loadMissing('questions.options');
        $total = $responses()->count();

        $answered = $answers()->where('answers.is_answered', true)
            ->groupBy('answers.question_id')
            ->selectRaw('answers.question_id, COUNT(*) AS total')
            ->pluck('total', 'question_id');

        $optionCounts = $answers()
            ->join('answer_options', 'answer_options.answer_id', '=', 'answers.id')
            ->groupBy('answer_options.option_id')
            ->selectRaw('answer_options.option_id, COUNT(*) AS total')
            ->pluck('total', 'option_id');

        $scales = $answers()->whereNotNull('answers.scale_value')
            ->groupBy('answers.question_id', 'answers.scale_value')
            ->selectRaw('answers.question_id, answers.scale_value, COUNT(*) AS total')
            ->get()->groupBy('question_id');

        $ranked = $answers()->whereNotNull('answers.text_value')->selectRaw(
            'answers.question_id, answers.text_value,
             ROW_NUMBER() OVER (PARTITION BY answers.question_id
                 ORDER BY responses.submitted_at DESC, responses.id DESC) AS rn');
        $latest = DB::query()->fromSub($ranked, 't')->where('rn', '<=', 10)
            ->orderBy('rn')->get()->groupBy('question_id');

        $questions = $poll->questions->map(function ($question) use ($total, $answered, $optionCounts, $scales, $latest) {
            $n = (int) ($answered[$question->id] ?? 0);
            $row = [
                'id' => $question->id,
                'type' => $question->type,
                'text' => $question->text,
                'required' => $question->is_required,
                'answered' => $n,
                'skipped' => $total - $n,
            ];

            if ($question->hasOptions()) {
                $counts = $question->options->map(fn ($o) => (int) ($optionCounts[$o->id] ?? 0))->all();
                $percents = $question->type === 'single'
                    ? self::largestRemainder($counts)
                    : array_map(fn ($c) => $n ? (int) round($c * 100 / $n) : 0, $counts);
                $row['options'] = $question->options->values()->map(fn ($o, $i) => [
                    'id' => $o->id, 'text' => $o->text, 'count' => $counts[$i], 'percent' => $percents[$i],
                ])->all();
            } elseif ($question->type === 'scale') {
                $distribution = array_fill(1, $question->scale_max, 0);
                foreach ($scales[$question->id] ?? [] as $item) {
                    $distribution[$item->scale_value] = (int) $item->total;
                }
                $sum = 0;
                foreach ($distribution as $value => $count) {
                    $sum += $value * $count;
                }
                $row += [
                    'average' => $n ? round($sum / $n, 2) : 0,
                    'median' => self::median($distribution),
                    'distribution' => $distribution,
                ];
            } else {
                $row['latest'] = ($latest[$question->id] ?? collect())->pluck('text_value')->all();
            }

            return $row;
        })->all();

        return ['total' => $total, 'questions' => $questions];
    }

    /**
     * Метод наибольшего остатка в целых числах. При равных остатках
     * выигрывает вариант с меньшим порядковым номером.
     *
     * @param  list<int>  $counts  в порядке вариантов
     * @return list<int>
     */
    public static function largestRemainder(array $counts): array
    {
        $total = array_sum($counts);
        if ($total === 0) {
            return array_fill(0, count($counts), 0);
        }
        $percents = array_map(fn ($c) => intdiv($c * 100, $total), $counts);
        $remainders = array_map(fn ($c) => $c * 100 % $total, $counts);

        arsort($remainders); // сортировка в PHP 8 стабильна
        foreach (array_slice(array_keys($remainders), 0, 100 - array_sum($percents)) as $index) {
            $percents[$index]++;
        }

        return $percents;
    }

    /** @param array<int,int> $distribution значение => количество, по возрастанию значения */
    public static function median(array $distribution): int|float
    {
        $n = array_sum($distribution);
        if ($n === 0) {
            return 0;
        }
        $at = function (int $position) use ($distribution) {
            $seen = 0;
            foreach ($distribution as $value => $count) {
                if (($seen += $count) >= $position) {
                    return $value;
                }
            }
        };
        $median = ($at(intdiv($n + 1, 2)) + $at(intdiv($n, 2) + 1)) / 2;

        return fmod($median, 1) === 0.0 ? (int) $median : $median;
    }
}
