<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class UpdateProjectRequest extends StoreProjectRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }
}
