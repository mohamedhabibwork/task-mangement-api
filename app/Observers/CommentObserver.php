<?php

namespace App\Observers;

use App\Jobs\SendCommentNotifications;
use App\Models\Comment;
use Illuminate\Support\Facades\Auth;

class CommentObserver
{
    /**
     * Handle the Comment "created" event.
     */
    public function created(Comment $comment): void
    {
        // Get the task from the polymorphic relationship
        $task = $comment->commentable;
        
        if ($task && $task instanceof \App\Models\Task) {
            $commenter = $comment->user;
            
            // Dispatch job to send notifications
            SendCommentNotifications::dispatch($comment, $task, $commenter);
        }
    }

    /**
     * Handle the Comment "updated" event.
     */
    public function updated(Comment $comment): void
    {
        // Handle comment updates if needed
    }

    /**
     * Handle the Comment "deleted" event.
     */
    public function deleted(Comment $comment): void
    {
        // Handle comment deletion if needed
    }

    /**
     * Handle the Comment "restored" event.
     */
    public function restored(Comment $comment): void
    {
        // Handle comment restoration if needed
    }

    /**
     * Handle the Comment "force deleted" event.
     */
    public function forceDeleted(Comment $comment): void
    {
        // Handle force delete if needed
    }
} 