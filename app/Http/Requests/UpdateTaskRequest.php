<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class UpdateTaskRequest extends StoreTaskRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }
}
