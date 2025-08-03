<?php

namespace App\Http\Requests\Api;

use App\Enums\TaskStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'status' => ['sometimes', 'required', new Enum(TaskStatusEnum::class)],
            'due_date' => 'sometimes|required|date|after:today',
            'assigned_to_id' => 'sometimes|nullable|exists:users,id',
        ];
    }

}
