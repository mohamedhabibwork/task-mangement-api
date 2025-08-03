<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\Task;
use App\Observers\CommentObserver;
use App\Observers\TaskObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\Response;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Http\Resources\Json\JsonResource;
    
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register observers
        Task::observe(TaskObserver::class);
        Comment::observe(CommentObserver::class);


        $responseSuccess = function ($data, ?string $message = null, int $code = 200, $pagination = false) {
            if (! $pagination) {
                if ($data instanceof JsonResource) {
                    $additional = $data->additional ?? [];
                    if (filled($additional)) {
                        $data = $data->toArray(request());
                        $data = array_merge($data, $additional);
                    }
                }

                return response()->json([
                    'status' => 'Success',
                    'message' => $message,
                    'data' => $data,
                ], $code);
            } else {

                return response()->json([
                    'status' => 'Success',
                    'message' => $message,
                    'data' => ['current_page' => 1, 'data' => $data['data'], 'first_page_url' => '', 'from' => 1],
                ], $code);
            }
        };

        $responseError = function (?string $message, int $code, $data = null) {
            return response()->json([
                'status' => 'Error',
                'message' => $message,
                'data' => $data,
            ], $code);
        };

        ResponseFactory::macro('success', $responseSuccess);
        ResponseFactory::macro('error', $responseError);
        Response::macro('success', $responseSuccess);
        Response::macro('error', $responseError);

    }
}
