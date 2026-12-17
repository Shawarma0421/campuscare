<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Issue\AssignIssueRequest;
use App\Http\Requests\Issue\StoreIssueRequest;
use App\Http\Requests\Issue\UpdateIssueRequest;
use App\Http\Requests\Issue\UpdateIssueStatusRequest;
use App\Http\Resources\IssueResource;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Issue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class IssueController extends Controller
{
    // Relationships loaded with every issue (avoids the "N+1 queries" problem)
    private const RELATIONS = ['category', 'reporter', 'assignee', 'department'];

    // GET /api/v1/issues?status=&priority=&category_id=&search=&mine=1&assigned_to_me=1&per_page=
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Issue::class);

        $filters = $request->validate([
            'status'         => ['nullable', Rule::in(Issue::STATUSES)],
            'priority'       => ['nullable', Rule::in(Issue::PRIORITIES)],
            'category_id'    => ['nullable', 'integer'],
            'search'         => ['nullable', 'string', 'max:100'],
            'mine'           => ['nullable', 'boolean'],
            'assigned_to_me' => ['nullable', 'boolean'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $issues = Issue::query()
            ->with(self::RELATIONS)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($q, $priority) => $q->where('priority', $priority))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->boolean('mine'), fn ($q) => $q->where('reporter_id', $request->user()->id))
            ->when($request->boolean('assigned_to_me'), fn ($q) => $q->where('assigned_to', $request->user()->id))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return IssueResource::collection($issues);
    }

    // POST /api/v1/issues (multipart/form-data when photos are included)
    public function store(StoreIssueRequest $request): JsonResponse
    {
        Gate::authorize('create', Issue::class);
        $user = $request->user();

        $issue = DB::transaction(function () use ($request, $user) {
            $data = $request->safe()->except('photos');
            $data['priority'] ??= Category::find($data['category_id'])?->default_priority ?? 'medium';
            $data['status'] = 'submitted';

            // reporter_id is set by the relationship, never from the request
            $issue = $user->reportedIssues()->create($data);

            $issue->history()->create([
                'changed_by' => $user->id,
                'new_status' => 'submitted',
                'note'       => 'Issue reported',
            ]);

            foreach ($request->file('photos', []) as $photo) {
                $issue->attachments()->create([
                    'filename'    => $photo->getClientOriginalName(),
                    'filepath'    => $photo->store("issues/{$issue->id}", 'local'), // private storage
                    'file_type'   => $photo->getMimeType(),
                    'file_size'   => $photo->getSize(),
                    'uploaded_by' => $user->id,
                ]);
            }

            return $issue;
        });

        return (new IssueResource($issue->load([...self::RELATIONS, 'attachments', 'history.changedBy'])))
            ->response()
            ->setStatusCode(201);
    }

    // GET /api/v1/issues/{issue}
    public function show(Issue $issue): IssueResource
    {
        Gate::authorize('view', $issue);

        return new IssueResource($issue->load([...self::RELATIONS, 'attachments', 'history.changedBy']));
    }

    // PUT/PATCH /api/v1/issues/{issue}
    public function update(UpdateIssueRequest $request, Issue $issue): IssueResource
    {
        Gate::authorize('update', $issue);

        $issue->update($request->validated());

        return new IssueResource($issue->load(self::RELATIONS));
    }

    // PATCH /api/v1/issues/{issue}/status
    public function updateStatus(UpdateIssueStatusRequest $request, Issue $issue): IssueResource
    {
        Gate::authorize('updateStatus', $issue);

        $oldStatus = $issue->status;
        $newStatus = $request->validated('status');

        DB::transaction(function () use ($request, $issue, $oldStatus, $newStatus) {
            $issue->status = $newStatus;

            if ($newStatus === 'resolved') {
                $issue->resolved_at = now();
            } elseif ($newStatus !== 'closed') {
                $issue->resolved_at = null; // reopened
            }

            $issue->save();

            $issue->history()->create([
                'changed_by' => $request->user()->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'note'       => $request->validated('note'),
            ]);
        });

        return new IssueResource($issue->load([...self::RELATIONS, 'history.changedBy']));
    }

    // PATCH /api/v1/issues/{issue}/assign (admin only)
    public function assign(AssignIssueRequest $request, Issue $issue): IssueResource
    {
        Gate::authorize('assign', $issue);

        DB::transaction(function () use ($request, $issue) {
            $issue->fill($request->validated());
            $oldStatus = $issue->status;

            // Assigning someone moves a new issue forward in the workflow
            if ($issue->assigned_to && in_array($oldStatus, ['submitted', 'acknowledged'], true)) {
                $issue->status = 'assigned';
                $issue->history()->create([
                    'changed_by' => $request->user()->id,
                    'old_status' => $oldStatus,
                    'new_status' => 'assigned',
                    'note'       => 'Assigned to staff',
                ]);
            }

            $issue->save();

            $this->audit($request, 'issue.assigned', "Issue #{$issue->id} assigned to user #{$issue->assigned_to}, department #{$issue->department_id}");
        });

        return new IssueResource($issue->load([...self::RELATIONS, 'history.changedBy']));
    }

    // DELETE /api/v1/issues/{issue} (admin only, soft delete)
    public function destroy(Request $request, Issue $issue): Response
    {
        Gate::authorize('delete', $issue);

        $issue->delete();

        $this->audit($request, 'issue.deleted', "Issue #{$issue->id} ({$issue->title}) soft-deleted");

        return response()->noContent();
    }

    // Brief: "audit critical actions"
    private function audit(Request $request, string $action, string $details): void
    {
        AuditLog::create([
            'user_id'    => $request->user()->id,
            'action'     => $action,
            'details'    => $details,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}