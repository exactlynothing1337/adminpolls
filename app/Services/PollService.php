<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Создание, редактирование, смена статуса, копирование и удаление опросов. */
class PollService
{
    /** Всё разрешено (черновик). */
    public const FULL = 'full';

    /** Опубликован/закрыт без ответов: структура заморожена. */
    public const STRUCTURE_LOCKED = 'structure';

    /** Есть ответы: только заголовок, описание, период и тексты. */
    public const TEXTS_ONLY = 'texts';

    public function editLevel(Poll $poll): string
    {
        return match (true) {
            $poll->responses()->exists() => self::TEXTS_ONLY,
            $poll->status !== 'draft' => self::STRUCTURE_LOCKED,
            default => self::FULL,
        };
    }

    public function create(array $data): Poll
    {
        return DB::transaction(function () use ($data) {
            // Явно отделяем вопросы: внутри db:seed защита mass assignment отключена.
            $poll = Poll::create(Arr::except($data, 'questions'));
            $this->replaceStructure($poll, $data['questions']);

            return $poll;
        });
    }

    public function update(Poll $poll, array $data): Poll
    {
        return DB::transaction(function () use ($poll, $data) {
            // Блокировка: отправка ответов берёт shared-lock на тот же опрос,
            // поэтому уровень редактирования не изменится посреди сохранения.
            $poll = Poll::lockForUpdate()->findOrFail($poll->id);
            $level = $this->editLevel($poll);
            $poll->load('questions.options');

            if ($level === self::FULL) {
                $poll->update(Arr::except($data, 'questions'));
                $this->replaceStructure($poll, $data['questions']);

                return $poll;
            }

            $this->assertAllowedChanges($poll, $data, $level);
            unset($data['auto_publish']);
            $poll->update(Arr::except($data, 'questions'));
            $this->updateTexts($poll, $data['questions'], $level);

            return $poll;
        });
    }

    private function assertAllowedChanges(Poll $poll, array $data, string $level): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['questions' => $message]);
        $incoming = array_values($data['questions']);
        $ids = array_map(fn ($q) => (int) ($q['id'] ?? 0), $incoming);
        $existing = $poll->questions->keyBy('id');

        if (count($ids) !== $existing->count() || array_diff($existing->keys()->all(), $ids) !== []) {
            $fail('Добавлять и удалять вопросы нельзя.');
        }
        if ($level === self::TEXTS_ONLY) {
            if ($ids !== $existing->keys()->all()) {
                $fail('Менять порядок вопросов после получения ответов нельзя.');
            }
            if ((int) $data['category_id'] !== (int) $poll->category_id) {
                throw ValidationException::withMessages(['category_id' => 'Категорию нельзя менять после получения ответов.']);
            }
        }

        foreach ($incoming as $input) {
            $question = $existing[(int) $input['id']];
            $changed = $input['type'] !== $question->type
                || (bool) $input['is_required'] !== $question->is_required;

            foreach (['min_choices' => 'multiple', 'max_choices' => 'multiple', 'scale_max' => 'scale'] as $field => $type) {
                $changed = $changed || ($question->type === $type && (int) ($input[$field] ?? 0) !== $question->{$field});
            }
            if ($changed) {
                $fail('Нельзя менять тип, параметры и обязательность вопроса.');
            }

            if ($question->hasOptions()) {
                $optionIds = array_map(fn ($o) => (int) ($o['id'] ?? 0), array_values($input['options'] ?? []));
                if ($optionIds !== $question->options->modelKeys()) {
                    $fail('Нельзя добавлять, удалять и переставлять варианты ответа.');
                }
            }
        }
    }

    private function updateTexts(Poll $poll, array $questions, string $level): void
    {
        foreach (array_values($questions) as $position => $input) {
            $question = $poll->questions->firstWhere('id', (int) $input['id']);
            $question->text = $input['text'];
            if ($level === self::STRUCTURE_LOCKED) {
                $question->position = $position + 1;
            }
            $question->save();

            if ($question->hasOptions()) {
                $this->saveOptions($question, $input['options'], $question->options->keyBy('id'));
            }
        }
    }

    /** Полная синхронизация структуры черновика: по id обновляем, остальное создаём/удаляем. */
    private function replaceStructure(Poll $poll, array $questions): void
    {
        $existing = $poll->questions()->with('options')->get()->keyBy('id');
        $kept = [];

        foreach (array_values($questions) as $position => $input) {
            $type = $input['type'];
            $question = $existing->get((int) ($input['id'] ?? 0)) ?? $poll->questions()->make();
            $question->fill([
                'type' => $type,
                'text' => $input['text'],
                'is_required' => (bool) $input['is_required'],
                'position' => $position + 1,
                'min_choices' => $type === 'multiple' ? (int) $input['min_choices'] : null,
                'max_choices' => $type === 'multiple' ? (int) $input['max_choices'] : null,
                'scale_max' => $type === 'scale' ? (int) $input['scale_max'] : null,
            ]);
            $question->poll_id = $poll->id;
            $current = $question->exists ? $question->options->keyBy('id') : collect();
            $question->save();
            $kept[] = $question->id;

            $this->saveOptions($question, $question->hasOptions() ? $input['options'] : [], $current);
        }

        foreach ($existing->except($kept) as $question) {
            $question->options->each->delete();
            $question->delete();
        }
    }

    private function saveOptions(Question $question, array $inputs, $current): void
    {
        $inputs = array_values($inputs);
        $keptIds = array_map(fn ($o) => (int) ($o['id'] ?? 0), $inputs);
        $current->except($keptIds)->each->delete();

        // Временные тексты, чтобы обмен названиями не нарушил уникальный индекс.
        foreach ($inputs as $input) {
            $option = $current->get((int) ($input['id'] ?? 0));
            if ($option && $option->text !== $input['text']) {
                DB::table('options')->where('id', $option->id)->update(['text' => "\x01{$option->id}"]);
            }
        }

        foreach ($inputs as $position => $input) {
            $option = $current->get((int) ($input['id'] ?? 0)) ?? $question->options()->make();
            $option->fill(['text' => $input['text'], 'position' => $position + 1]);
            $option->question_id = $question->id;
            $option->save();
        }
    }

    public function changeStatus(Poll $poll, string $status): void
    {
        DB::transaction(function () use ($poll, $status) {
            $poll = Poll::lockForUpdate()->findOrFail($poll->id);
            $allowed = ['draft' => 'published', 'published' => 'closed', 'closed' => 'published'];

            if ($allowed[$poll->status] !== $status) {
                $this->failStatus('Такой переход статуса запрещён.');
            }
            if ($status === 'published') {
                if ($poll->status === 'closed' && $poll->ends_at?->isPast()) {
                    $this->failStatus('Период проведения уже закончился: измените дату окончания.');
                }
                if (! $this->isPublishable($poll)) {
                    $this->failStatus('Нужен хотя бы один вопрос, и все вопросы должны соответствовать правилам типа.');
                }
            }

            $poll->status = $status;
            $poll->save();
        });
    }

    public function isPublishable(Poll $poll): bool
    {
        $questions = $poll->questions()->with('options')->get();

        return $questions->isNotEmpty() && $questions->every(function (Question $q) {
            $count = $q->options->count();

            return match ($q->type) {
                'single' => $count >= 2 && $count <= 6,
                'multiple' => $count >= 2 && $count <= 6 && $q->min_choices >= 1
                    && $q->min_choices <= $q->max_choices && $q->max_choices <= $count,
                'scale' => in_array($q->scale_max, [5, 10], true),
                default => true,
            };
        });
    }

    private function failStatus(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }

    public function copy(Poll $source): Poll
    {
        return DB::transaction(function () use ($source) {
            $source->load('questions.options');
            $copy = $source->replicate(['status', 'deleted_at', 'auto_publish']);
            $copy->title = $this->copyTitle($source->title);
            $copy->status = 'draft';
            $copy->save();

            foreach ($source->questions as $question) {
                $newQuestion = $question->replicate();
                $newQuestion->poll_id = $copy->id;
                $newQuestion->save();

                foreach ($question->options as $option) {
                    $newOption = $option->replicate();
                    $newOption->question_id = $newQuestion->id;
                    $newOption->save();
                }
            }

            return $copy;
        });
    }

    private function copyTitle(string $title): string
    {
        for ($n = 1; ; $n++) {
            $suffix = $n === 1 ? ' (копия)' : " (копия $n)";
            $candidate = mb_substr($title, 0, 255 - mb_strlen($suffix)).$suffix;

            if (! Poll::where('title', $candidate)->exists()) {
                return $candidate;
            }
        }
    }
}
