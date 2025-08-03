<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCommentRequest;
use App\Http\Requests\Api\UpdateCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Task;
use App\Traits\HasCaching;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class CommentController extends Controller
{
    use HasCaching;

    /**
     * Display a listing of comments for a task.
     */
    public function index(Task $task): JsonResponse
    {
        $this->authorize('viewAny', [Comment::class, $task]);

        $user = auth()->user();
        $cacheKey = "task_{$task->id}_comments_user_{$user->id}";
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey . $task->updated_at->timestamp);
        $etagResponse = $this->checkEtag(request(), $etag);
        if ($etagResponse) {
            return $etagResponse;
        }

        $comments = Cache::remember($cacheKey, 300, function () use ($task) {
            return $task->comments()->with(['user', 'commentable'])->latest()->paginate(15);
        });

        return $this->addCacheHeaders(
            response()->success(CommentResource::collection($comments), 'Comments retrieved successfully'),
            $etag
        );
    }

    /**
     * Store a newly created comment in storage.
     */
    public function store(StoreCommentRequest $request, Task $task): JsonResponse
    {
        $this->authorize('create', [Comment::class, $task]);

        $comment = $task->comments()->create([
            'comment' => $request->comment,
            'user_id' => auth()->id(),
        ]);

        $comment->load(['user', 'commentable']);

        // Clear related caches
        $this->clearCommentCaches($task);

        return response()->success(new CommentResource($comment), 'Comment created successfully', 201);
    }

    /**
     * Display the specified comment.
     */
    public function show(Comment $comment): JsonResponse
    {
        $this->authorize('view', $comment);

        $user = auth()->user();
        $cacheKey = "comment_{$comment->id}_user_{$user->id}";
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey . $comment->updated_at->timestamp);
        $etagResponse = $this->checkEtag(request(), $etag);
        if ($etagResponse) {
            return $etagResponse;
        }

        $commentData = Cache::remember($cacheKey, 300, function () use ($comment) {
            $comment->load(['user', 'commentable']);
            return new CommentResource($comment);
        });

        return $this->addCacheHeaders(
            response()->success($commentData, 'Comment retrieved successfully'),
            $etag
        );
    }

    /**
     * Update the specified comment in storage.
     */
    public function update(UpdateCommentRequest $request, Comment $comment): JsonResponse
    {
        $this->authorize('update', $comment);

        $comment->update($request->validated());
        $comment->load(['user', 'commentable']);

        // Clear related caches
        $this->clearCommentCaches($comment->commentable);

        return response()->success(new CommentResource($comment), 'Comment updated successfully');
    }

    /**
     * Remove the specified comment from storage.
     */
    public function destroy(Comment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);

        $commentable = $comment->commentable;
        $comment->delete();

        // Clear related caches
        $this->clearCommentCaches($commentable);

        return response()->success(null, 'Comment deleted successfully');
    }

    /**
     * Clear related comment caches
     */
    private function clearCommentCaches($commentable): void
    {
        if ($commentable instanceof Task) {
            $this->clearCaches([
                "task_{$commentable->id}_comments",
                "task_{$commentable->id}",
            ]);
        }
    }
}
