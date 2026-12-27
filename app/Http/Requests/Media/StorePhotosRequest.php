<?php

namespace App\Http\Requests\Media;

use App\Enums\MediaVisibility;
use App\Http\Requests\Media\Concerns\ValidatesMediaText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePhotosRequest extends FormRequest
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
        $dimension = (int) config('media.max_photo_dimension');

        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.(int) config('media.max_photos_per_upload')],
            // "mimes" and "mimetypes" check the MIME type detected from the file's contents, not its name.
            'photos.*' => [
                'bail', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.(int) config('media.max_photo_kb'), "dimensions:max_width={$dimension},max_height={$dimension}",
            ],
            // Titles default to the file name when left empty.
            'titles' => ['nullable', 'array'],
            'titles.*' => $this->titleRules(required: false),
            // One description per photo (added by JavaScript), or a single "description" for all of
            // them, which is the only field the form shows without JavaScript.
            'descriptions' => config('media.description_required')
                ? ['required_without:description', 'array', 'size:'.count((array) $this->file('photos'))]
                : ['nullable', 'array'],
            'descriptions.*' => $this->descriptionRules(),
            'description' => [
                ...(config('media.description_required') ? ['required_without:descriptions'] : []),
                ...array_replace($this->descriptionRules(), [0 => 'nullable']),
            ],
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
