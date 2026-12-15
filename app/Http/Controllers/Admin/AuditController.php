<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'actor' => ['nullable', 'string', 'max:64'],
            'entity' => ['nullable', 'string', 'max:32'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $day = fn (string $date) => CarbonImmutable::parse($date, config('polls.timezone'))->startOfDay();

        return view('admin.audit', [
            'filters' => $filters,
            'actors' => AuditLog::distinct()->orderBy('actor')->pluck('actor'),
            'entities' => AuditLog::distinct()->orderBy('entity_type')->pluck('entity_type'),
            'logs' => AuditLog::query()
                ->when($filters['actor'] ?? null, fn ($q, $v) => $q->where('actor', $v))
                ->when($filters['entity'] ?? null, fn ($q, $v) => $q->where('entity_type', $v))
                ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $day($v)->utc()))
                ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<', $day($v)->addDay()->utc()))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }
}
