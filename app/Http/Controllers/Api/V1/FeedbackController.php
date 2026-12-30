<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Feedback\StoreFeedbackRequest;
use App\Http\Resources\FeedbackResource;
use App\Models\Feedback;
use App\Models\Issue;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class FeedbackController extends Controller
{
    // GET /api/v1/issues/{issue}/feedback
    public function show(Issue $issue): FeedbackResource
    {
        Gate::authorize('view', [Feedback::class, $issue]);

        return new FeedbackResource($issue->feedback()->firstOrFail());
    }

    // POST /api/v1/issues/{issue}/feedback
    public function store(StoreFeedbackRequest $request, Issue $issue): JsonResponse
    {
        Gate::authorize('create', [Feedback::class, $issue]);

        $feedback = $issue->feedback()->create([
            'user_id' => $request->user()->id,
            'rating'  => $request->validated('rating'),
            'comment' => $request->validated('comment'),
        ]);

        return (new FeedbackResource($feedback))
            ->response()
            ->setStatusCode(201);
    }
}