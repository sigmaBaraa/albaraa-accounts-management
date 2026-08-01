<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AiPreviewRequest extends FormRequest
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
        return [
            'source_text' => ['required', 'string', 'max:20000'],
        ];
    }
}
