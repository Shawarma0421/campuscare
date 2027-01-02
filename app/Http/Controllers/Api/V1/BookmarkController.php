<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\IssueResource;
use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BookmarkController extends Controller
{
    // GET /api/v1/bookmarks  (issues the logged-in user follows, newest first)
    public function index(Request $request): AnonymousResourceCollection
    {
        $issues = $request->user()
            ->bookmarkedIssues()
            ->with(['category', 'reporter', 'assignee', 'department'])
            ->latest('bookmarks.created_at')
            ->paginate(15);

        return IssueResource::collection($issues);
    }

    // PUT /api/v1/issues/{issue}/bookmark  (follow; calling it twice is harmless)
    public function store(Request $request, Issue $issue): Response
    {
        Gate::authorize('view', $issue);

        $request->user()->bookmarkedIssues()->syncWithoutDetaching([$issue->id]);

        return response()->noContent();
    }

    // DELETE /api/v1/issues/{issue}/bookmark  (unfollow)
    public function destroy(Request $request, Issue $issue): Response
    {
        $request->user()->bookmarkedIssues()->detach($issue->id);

        return response()->noContent();
    }
}
