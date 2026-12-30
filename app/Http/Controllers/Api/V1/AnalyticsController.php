<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AnalyticsController extends Controller
{
    // Used when an issue has no department yet
    private const DEFAULT_SLA_HOURS = 48;

    private const COMPLETED_STATUSES = ['resolved', 'closed'];

    // GET /api/v1/admin/analytics?category_id=&department_id=&building=&from=&to=
    public function admin(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category_id'   => ['nullable', 'integer', 'exists:categories,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'building'      => ['nullable', 'string', 'max:100'],
            'from'          => ['nullable', 'date'],
            'to'            => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $issues = Issue::query()
            ->with(['category:id,name', 'department:id,sla_hours'])
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))
            ->when($filters['building'] ?? null, fn ($q, $building) => $q->where('location_building', $building))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->get(['id', 'category_id', 'department_id', 'status', 'location_building', 'created_at', 'resolved_at']);

        $now = now();

        [$completed, $open] = $issues->partition(
            fn (Issue $issue) => in_array($issue->status, self::COMPLETED_STATUSES, true)
        );

        // Only completed issues with a resolved_at time can be measured against the SLA
        $measured = $completed->filter(fn (Issue $issue) => $issue->resolved_at !== null);

        $resolutionHours = $measured->map(
            fn (Issue $issue) => $this->hoursBetween($issue->created_at, $issue->resolved_at)
        );

        $compliant = $measured->filter(
            fn (Issue $issue) => $this->hoursBetween($issue->created_at, $issue->resolved_at) <= $this->slaHours($issue)
        )->count();

        $overdue = $open->filter(
            fn (Issue $issue) => $this->hoursBetween($issue->created_at, $now) > $this->slaHours($issue)
        )->count();

        return response()->json([
            'total'              => $issues->count(),
            'open'               => $open->count(),
            'completed'          => $completed->count(),
            'overdue'            => $overdue,
            'compliant'          => $compliant,
            'as_of'              => $now->toIso8601String(),
            'mean_hours'         => $measured->isEmpty() ? null : round($resolutionHours->avg(), 1),
            'compliance_percent' => $measured->isEmpty() ? null : round($compliant / $measured->count() * 100, 1),
            'categories'         => $this->buckets($issues->groupBy(fn (Issue $issue) => $issue->category?->name ?? 'Uncategorised')),
            'locations'          => $this->buckets($issues->groupBy('location_building')),
        ]);
    }

    // GET /api/v1/staff/counts  (issues assigned to the logged-in staff member, grouped by status)
    public function staffCounts(Request $request): JsonResponse
    {
        $counts = Issue::query()
            ->where('assigned_to', $request->user()->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Always return all six statuses, even when the count is 0, so the chart keeps its shape
        $data = collect(Issue::STATUSES)->map(fn (string $status) => [
            'label' => $status,
            'count' => (int) ($counts[$status] ?? 0),
        ]);

        return response()->json([
            'page'  => 1,
            'total' => $data->sum('count'),
            'data'  => $data->values(),
        ]);
    }

    private function slaHours(Issue $issue): int
    {
        return (int) ($issue->department?->sla_hours ?? self::DEFAULT_SLA_HOURS);
    }

    private function hoursBetween(CarbonInterface $start, CarbonInterface $end): float
    {
        return $start->diffInMinutes($end, true) / 60;
    }

    private function buckets(Collection $groups): array
    {
        return $groups
            ->map(fn (Collection $items, $label) => ['label' => (string) $label, 'count' => $items->count()])
            ->sortByDesc('count')
            ->values()
            ->all();
    }
}