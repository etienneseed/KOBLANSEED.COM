<?php

namespace App\Http\Requests\Media;

use App\Enums\MediaVisibility;
use App\Http\Requests\Media\Concerns\ValidatesMediaText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVideoRequest extends FormRequest
{
    use ValidatesMediaText;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // "mimes" and "mimetypes" check the MIME type detected from the file's contents, not its name.
            'video' => [
                'bail', 'required', 'file', 'mimes:mp4,webm', 'mimetypes:video/mp4,video/webm',
                'max:'.(int) config('media.max_video_kb'),
            ],
            'title' => $this->titleRules(),
            'description' => $this->descriptionRules(),
            'visibility' => ['required', Rule::enum(MediaVisibility::class)],
        ];
    }
}
