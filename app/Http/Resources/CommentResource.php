<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'comment' => $this->comment,
            'task_id' => $this->commentable_id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->getKey(),
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                ];
            }),
            'task' => $this->whenLoaded('commentable', function () {
                return [
                    'id' => $this->commentable->getKey(),
                    'title' => $this->commentable->title,
                ];
            }),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
} 