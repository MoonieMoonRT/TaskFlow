<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user()?->can('submit', $task) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'evidence' => ['required', 'file', 'mimes:png', 'mimetypes:image/png', 'max:2048'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'evidence.required' => 'Please upload a PNG evidence image before submitting.',
            'evidence.mimes' => 'Evidence must be a PNG image file.',
            'evidence.mimetypes' => 'Evidence must be a valid PNG image.',
            'evidence.max' => 'Evidence file size must not exceed 2 MB (2048 KB).',
        ];
    }
}
