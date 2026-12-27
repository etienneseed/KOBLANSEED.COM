<?php

namespace App\Http\Requests\Media\Concerns;

trait ValidatesMediaText
{
    /**
     * @return list<string>
     */
    protected function titleRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'max:255'];
    }

    /**
     * Description rules from config/media.php: optional by default, with a configurable maximum length.
     *
     * @return list<string>
     */
    protected function descriptionRules(): array
    {
        return [
            config('media.description_required') ? 'required' : 'nullable',
            'string',
            'max:'.(int) config('media.description_max_length'),
        ];
    }
}
