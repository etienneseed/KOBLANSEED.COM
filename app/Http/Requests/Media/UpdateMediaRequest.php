<?php

namespace App\Http\Requests\Media;

use App\Enums\MediaVisibility;
use App\Http\Requests\Media\Concerns\ValidatesMediaText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    use ValidatesMediaText;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('media')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => $this->titleRules(),
            'description' => $this->descriptionRules(),
            'visibility' => ['required', Rule::enum(MediaVisibility::class)],
        ];
    }
}
