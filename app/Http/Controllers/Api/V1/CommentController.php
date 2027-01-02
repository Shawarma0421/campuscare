<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Issue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    // GET /api/v1/issues/{issue}/comments
    public function index(Request $request, Issue $issue): AnonymousResourceCollection
    {
        Gate::authorize('view', $issue);

        $comments = $issue->comments()
            ->with('user')
            // Students never receive internal staff notes
            ->when(! $request->user()->can('viewInternal', Comment::class), fn ($q) => $q->where('is_internal', false))
            // Only admins can still see comments they have hidden
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->whereNull('hidden_at'))
            ->oldest()
            ->get();

        return CommentResource::collection($comments);
    }

    // POST /api/v1/issues/{issue}/comments
    public function store(StoreCommentRequest $request, Issue $issue): JsonResponse
    {
        Gate::authorize('create', [Comment::class, $issue]);

        $isInternal = $request->boolean('is_internal');

        if ($isInternal) {
            Gate::authorize('createInternal', Comment::class); // 403 for students
        }

        $comment = $issue->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
            'is_internal' => $isInternal,
        ]);

        return (new CommentResource($comment->load('user')))
            ->response()
            ->setStatusCode(201);
    }

    // PATCH /api/v1/comments/{comment}/moderation  (admin only, body: {"hidden": true|false})
    public function moderate(Request $request, Comment $comment): CommentResource
    {
        Gate::authorize('moderate-comments');

        $hidden = $request->validate(['hidden' => ['required', 'boolean']])['hidden'];

        $comment->forceFill(['hidden_at' => $hidden ? now() : null])->save();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $hidden ? 'comment.hidden' : 'comment.unhidden',
            'details' => "Comment #{$comment->id} on issue #{$comment->issue_id}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return new CommentResource($comment->load('user'));
    }

    // DELETE /api/v1/comments/{comment}
    public function destroy(Request $request, Comment $comment): Response
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        // Brief: admins moderate comments, so record it when an admin removes someone else's comment
        if ($request->user()->id !== $comment->user_id) {
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'comment.moderated',
                'details' => "Comment #{$comment->id} on issue #{$comment->issue_id} removed",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return response()->noContent();
    }
}
