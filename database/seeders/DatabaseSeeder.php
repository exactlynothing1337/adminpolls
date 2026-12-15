<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Poll;
use App\Models\User;
use App\Services\PollService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(PollService $polls): void
    {
        foreach (['admin' => ['toor', 'admin'], 'analyst' => ['an@lyst-2026', 'analyst']] as $login => [$password, $role]) {
            $user = User::firstOrNew(['login' => $login]);
            $user->password = $password; // хешируется кастом модели
            $user->role = $role;
            $user->save();
        }

        $categories = [];
        foreach ($this->read('categories') as $item) {
            $categories[$item['title']] = Category::firstOrCreate(['title' => $item['title']])->id;
        }

        foreach ($this->read('polls') as $item) {
            $date = fn (?string $v) => $v ? CarbonImmutable::parse($v)->utc() : null;
            $poll = $polls->create([
                'category_id' => $categories[$item['category']],
                'title' => $item['title'],
                'description' => $item['description'],
                'starts_at' => $date($item['starts_at']),
                'ends_at' => $date($item['ends_at']),
                'auto_publish' => false,
                'questions' => array_map(fn (array $q) => [
                    'type' => $q['type'],
                    'text' => $q['text'],
                    'is_required' => $q['required'],
                    'scale_max' => $q['scale_max'] ?? null,
                    'min_choices' => $q['min_choices'] ?? null,
                    'max_choices' => $q['max_choices'] ?? null,
                    'options' => array_map(fn ($text) => ['text' => $text], $q['options'] ?? []),
                ], $item['questions']),
            ]);
            $poll->status = $item['status'];
            $poll->save();
        }
    }

    private function read(string $name): array
    {
        return json_decode(file_get_contents(base_path("media/$name.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
