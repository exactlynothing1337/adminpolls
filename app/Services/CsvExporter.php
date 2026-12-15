<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Response;
use Illuminate\Support\Facades\DB;

/** Потоковый экспорт порциями по 500 строк: память не растёт с числом прохождений. */
class CsvExporter
{
    public function stream(Poll $poll, array $filters): void
    {
        set_time_limit(0); // 50 000 строк могут выгружаться дольше стандартных 30 с.
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        $questions = $poll->questions()->get();

        // Заголовок столбца — все формулировки, которые видели участники выборки.
        $seen = DB::table('answers')
            ->whereIn('response_id', Response::where('poll_id', $poll->id)->filter($filters)->select('id'))
            ->groupBy('question_id', 'question_text')
            ->select('question_id', 'question_text')
            ->get()->groupBy('question_id');

        $this->row($out, [
            'ID', 'Дата и время', 'Ссылка', 'Код', 'IP', 'User-Agent', 'Длительность', 'Подозрительное', 'Исключено',
            ...$questions->map(fn ($q) => ($seen[$q->id] ?? null)?->pluck('question_text')->implode(' / ') ?: $q->text),
        ]);

        Response::where('poll_id', $poll->id)->filter($filters)->with(['link', 'answers.options'])
            ->chunkById(500, function ($chunk) use ($out, $questions) {
                foreach ($chunk as $response) {
                    $answers = $response->answers->keyBy('question_id');
                    $this->row($out, [
                        $response->id,
                        $response->submitted_at->timezone(config('polls.timezone'))->format('d.m.Y H:i:s'),
                        $response->link->title.($response->link->trashed() ? ' (удалена)' : ''),
                        $response->link->code,
                        $response->ip,
                        $response->user_agent,
                        \App\Support\Format::duration($response->duration_seconds),
                        $response->is_suspicious ? 'да' : 'нет',
                        $response->is_excluded ? 'да' : 'нет',
                        ...$questions->map(fn ($q) => $answers->get($q->id)?->display() ?? ''),
                    ]);
                }
            });

        fclose($out);
    }

    private function row($out, array $values): void
    {
        // Защита от CSV-инъекции: Excel не должен исполнять ответы как формулы.
        $safe = array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v, $values);
        fputcsv($out, $safe, ';', '"', '');
    }
}
