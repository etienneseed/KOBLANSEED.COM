<?php

namespace App\Http\Requests\Media;

use App\Enums\MediaVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $dimension = (int) config('media.max_photo_dimension');

        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.(int) config('media.max_photos_per_upload')],
            // "mimes" and "mimetypes" check the MIME type detected from the file's contents, not its name.
            'photos.*' => [
                'bail', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.(int) config('media.max_photo_kb'), "dimensions:max_width={$dimension},max_height={$dimension}",
            ],
            'titles' => ['nullable', 'array'],
            'titles.*' => ['nullable', 'string', 'max:120'],
            'descriptions' => ['nullable', 'array'],
            'descriptions.*' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::enum(MediaVisibility::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'photos.*' => 'photo',
            'titles.*' => 'title',
            'descriptions.*' => 'description',
        ];
    }
}
