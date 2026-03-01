<?php

namespace App\Http\Requests\Api;

use App\Enums\EventSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IngestWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source' => [
                'required',
                'string',
                Rule::in(EventSource::values()),
            ],
            'payload' => ['required', 'array'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'source' => $this->route('source'),
            'payload' => $this->json()->all(),
        ]);
    }
}
