<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTaskRequest;
use App\Http\Requests\Api\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\User;
use App\Traits\HasCaching;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class TaskController extends Controller
{
    use HasCaching;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $cacheKey = $this->getTasksCacheKey($user, $request);
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey);
        $etagResponse = $this->checkEtag($request, $etag);
        if ($etagResponse) {
            return $etagResponse;
        }
        
        $tasks = Cache::remember($cacheKey, 300, function () use ($user, $request) {
            $query = Task::with(['creator', 'assignee'])
                ->withCount('comments');

            // Filter by status
            if ($request->filled('status')) {
                $status = TaskStatusEnum::tryFrom($request->status);
                if ($status) {
                    $query->byStatus($status);
                }
            }

            // Filter by assigned user
            if ($request->filled('assigned_to')) {
                $query->where('assigned_to_id', $request->assigned_to);
            }

            // Filter by creator
            if ($request->filled('created_by')) {
                $query->where('created_by_id', $request->created_by);
            }

            // Search functionality
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            return $query->latest()->paginate(15);
        });

        // Store cache key for later clearing
        $this->storeCacheKey($cacheKey, $user->id);

        return $this->addCacheHeaders(
            response()->success(TaskResource::collection($tasks), 'Tasks retrieved successfully'),
            $etag
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $user = auth()->user();
        
        $task = Task::create([
            'title' => $request->title,
            'description' => $request->description,
            'status' => $request->status,
            'due_date' => $request->due_date,
            'created_by_id' => $user->getKey(),
            'assigned_to_id' => $request->assigned_to_id,
        ]);

        $task->load(['creator', 'assignee']);

        // Clear related caches
        $this->clearTaskCaches($user);

        return response()->success(new TaskResource($task), 'Task created successfully', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Task $task): JsonResponse
    {
        $this->authorize('view', $task);
        
        $user = auth()->user();
        $cacheKey = $this->generateCacheKey("task_{$task->getKey()}", ['user_id' => $user->id]);
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey);
        $etagResponse = $this->checkEtag(request(), $etag);
        if ($etagResponse) {
            return $etagResponse;
        }
        
        $taskData = Cache::remember($cacheKey, 300, function () use ($task) {
            return $task->load(['creator', 'assignee', 'comments.user']);
        });

        // Store cache key for later clearing
        $this->storeCacheKey($cacheKey, $user->id);

        return $this->addCacheHeaders(
            response()->success(new TaskResource($taskData), 'Task retrieved successfully'),
            $etag
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $task->update($request->validated());
        $task->load(['creator', 'assignee']);

        // Clear related caches
        $this->clearTaskCaches(auth()->user());

        return response()->success(new TaskResource($task), 'Task updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        // Clear related caches
        $this->clearTaskCaches(auth()->user());

        return response()->success(null, 'Task deleted successfully');
    }

    /**
     * Assign task to a user.
     */
    public function assign(Request $request, Task $task): JsonResponse
    {
        $this->authorize('assign', $task);

        $request->validate([
            'assigned_to_id' => 'required|exists:users,id',
        ]);

        $task->update(['assigned_to_id' => $request->assigned_to_id]);
        $task->load(['creator', 'assignee']);

        // Clear related caches
        $this->clearTaskCaches(auth()->user());

        return response()->success(new TaskResource($task), 'Task assigned successfully');
    }

    /**
     * Get tasks assigned to the authenticated user.
     */
    public function myTasks(Request $request): JsonResponse
    {
        $user = auth()->user();
        $cacheKey = $this->getMyTasksCacheKey($user, $request);
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey);
        $etagResponse = $this->checkEtag($request, $etag);
        if ($etagResponse) {
            return $etagResponse;
        }
        
        $tasks = Cache::remember($cacheKey, 300, function () use ($user, $request) {
            $query = Task::with(['creator', 'assignee'])
                ->withCount('comments')
                ->where('assigned_to_id', $user->id);

            // Filter by status
            if ($request->filled('status')) {
                $status = TaskStatusEnum::tryFrom($request->status);
                if ($status) {
                    $query->byStatus($status);
                }
            }

            return $query->latest()->paginate(15);
        });

        // Store cache key for later clearing
        $this->storeCacheKey($cacheKey, $user->id);

        return $this->addCacheHeaders(
            response()->success(TaskResource::collection($tasks), 'My tasks retrieved successfully'),
            $etag
        );
    }

    /**
     * Get available task statuses.
     */
    public function statuses(): JsonResponse
    {
        $cacheKey = 'task_statuses';
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey);
        $etagResponse = $this->checkEtag(request(), $etag);
        if ($etagResponse) {
            return $etagResponse;
        }
        
        $statuses = Cache::remember($cacheKey, 3600, function () {
            return [
                'values' => TaskStatusEnum::values(),
                'labels' => TaskStatusEnum::labels(),
            ];
        });

        return $this->addCacheHeaders(
            response()->success($statuses, 'Task statuses retrieved successfully'),
            $etag,
            3600,
            true
        );
    }

    /**
     * Get users for task assignment.
     */
    public function users(): JsonResponse
    {
        $cacheKey = 'users_for_assignment';
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey);
        $etagResponse = $this->checkEtag(request(), $etag);
        if ($etagResponse) {
            return $etagResponse;
        }
        
        $users = Cache::remember($cacheKey, 600, function () {
            return User::select('id', 'name', 'email')
                ->where('id', '!=', auth()->id())
                ->get();
        });

        return $this->addCacheHeaders(
            response()->success($users, 'Users retrieved successfully'),
            $etag,
            600
        );
    }

    /**
     * Generate cache key for tasks list
     */
    private function getTasksCacheKey(User $user, Request $request): string
    {
        $filters = [
            'user_id' => $user->id,
            'status' => $request->get('status'),
            'assigned_to' => $request->get('assigned_to'),
            'created_by' => $request->get('created_by'),
            'search' => $request->get('search'),
            'page' => $request->get('page', 1),
        ];
        
        return $this->generateCacheKey('tasks', $filters);
    }

    /**
     * Generate cache key for my tasks
     */
    private function getMyTasksCacheKey(User $user, Request $request): string
    {
        $filters = [
            'user_id' => $user->id,
            'status' => $request->get('status'),
            'page' => $request->get('page', 1),
        ];
        
        return $this->generateCacheKey('my_tasks', $filters);
    }

    /**
     * Clear related task caches
     */
    private function clearTaskCaches(User $user): void
    {
        // For simplicity, we'll clear all cache keys that might be related to tasks
        // In a production environment, you might want to use cache tags or a more sophisticated approach
        
        // Clear all cache keys that contain task-related patterns
        $keys = [
            "tasks_*",
            "my_tasks_*", 
            "task_*",
        ];
        
        // Since we can't easily clear by pattern, we'll use a different approach
        // We'll store cache keys in a separate cache entry and clear them
        $taskCacheKeys = Cache::get("task_cache_keys_{$user->id}", []);
        foreach ($taskCacheKeys as $key) {
            Cache::forget($key);
        }
        Cache::forget("task_cache_keys_{$user->id}");
    }
}
