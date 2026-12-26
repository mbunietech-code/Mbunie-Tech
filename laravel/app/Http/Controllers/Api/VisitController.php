<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Anonymous website analytics: what visitors look at and for how long. */
class VisitController extends Controller
{
    private const KEEP_DAYS = 180;

    public function store(Request $request): Response
    {
        $data = $request->validate([
            'visit' => ['required', 'uuid'],
            'path' => ['required', 'string', 'max:191', 'starts_with:/'],
            'view' => ['required', 'boolean'],
            'seconds' => ['required', 'integer', 'min:0', 'max:3600'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'mobile' => ['required', 'boolean'],
            'sections' => ['present', 'array', 'max:30'],
            'sections.*.name' => ['required', 'string', 'max:120'],
            'sections.*.seconds' => ['required', 'integer', 'min:1', 'max:3600'],
        ]);

        $row = [
            'visit_id' => $data['visit'],
            'path' => strtok($data['path'], '?#'),
            'country' => $this->country($request, $data['timezone'] ?? null),
            'device' => $data['mobile'] ? 'mobile' : 'desktop',
            'created_at' => now(),
        ];
        $rows = [$row + ['section' => null, 'seconds' => $data['seconds'], 'is_view' => (bool) $data['view']]];
        foreach ($data['sections'] as $section) {
            $rows[] = $row + ['section' => $section['name'], 'seconds' => $section['seconds'], 'is_view' => false];
        }
        DB::table('visit_events')->insert($rows);

        if (random_int(1, 200) === 1) {
            DB::table('visit_events')->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
        }

        return response()->noContent();
    }

    /** Cloudflare's country header when present, otherwise the browser's time zone. */
    private function country(Request $request, ?string $timezone): ?string
    {
        $code = strtoupper((string) $request->header('CF-IPCountry'));
        if (! preg_match('/^[A-Z]{2}$/', $code) || $code === 'XX') {
            $code = $timezone && in_array($timezone, timezone_identifiers_list(\DateTimeZone::ALL_WITH_BC), true)
                ? ((new \DateTimeZone($timezone))->getLocation()['country_code'] ?? '')
                : '';
        }

        return preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
    }

    public function summary(Request $request): JsonResponse
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $events = fn (): Builder => DB::table('visit_events')->where('created_at', '>=', now()->subDays($days));
        $views = 'SUM(CASE WHEN is_view THEN 1 ELSE 0 END)';

        $visits = $events()->distinct()->count('visit_id');
        $seconds = (int) $events()->whereNull('section')->sum('seconds');

        return response()->json([
            'days' => $days,
            'visits' => $visits,
            'views' => (int) $events()->where('is_view', true)->count(),
            'averageSeconds' => $visits ? (int) round($seconds / $visits) : 0,
            'pages' => $events()->whereNull('section')->groupBy('path')
                ->selectRaw("path, {$views} as views, SUM(seconds) as seconds")
                ->orderByDesc('views')->limit(10)->get()
                ->map(fn ($r) => ['path' => $r->path, 'views' => (int) $r->views, 'seconds' => (int) $r->seconds]),
            'sections' => $events()->whereNotNull('section')->groupBy('path', 'section')
                ->selectRaw('path, section, SUM(seconds) as seconds')
                ->orderByDesc('seconds')->limit(10)->get()
                ->map(fn ($r) => ['path' => $r->path, 'section' => $r->section, 'seconds' => (int) $r->seconds]),
            'countries' => $events()->groupBy('country')
                ->selectRaw('country, COUNT(DISTINCT visit_id) as visits')
                ->orderByDesc('visits')->limit(10)->get()
                ->map(fn ($r) => ['code' => $r->country, 'visits' => (int) $r->visits]),
            'devices' => $events()->groupBy('device')
                ->selectRaw('device, COUNT(DISTINCT visit_id) as visits')
                ->orderByDesc('visits')->get()
                ->map(fn ($r) => ['device' => $r->device, 'visits' => (int) $r->visits]),
        ]);
    }
}
