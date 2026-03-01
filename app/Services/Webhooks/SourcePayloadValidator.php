<?php

namespace App\Services\Webhooks;

use App\Enums\EventSource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class SourcePayloadValidator
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{valid: bool, errors: array<string, list<string>>}
     */
    public function validate(EventSource $source, array $payload): array
    {
        $validator = Validator::make($payload, $this->rulesFor($source));

        if ($validator->fails()) {
            /** @var array<string, list<string>> $errors */
            $errors = $validator->errors()->toArray();

            return [
                'valid' => false,
                'errors' => $errors,
            ];
        }

        return [
            'valid' => true,
            'errors' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function extractExternalEventId(EventSource $source, array $payload): ?string
    {
        return match ($source) {
            EventSource::Forms => $this->asString($payload['submission_id'] ?? null),
            EventSource::Payments => $this->asString($payload['payment_id'] ?? null),
            EventSource::Status => $this->asString($payload['notification_id'] ?? null),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function extractOccurredAt(EventSource $source, array $payload): ?Carbon
    {
        $value = match ($source) {
            EventSource::Forms => $payload['submitted_at'] ?? null,
            EventSource::Payments => $payload['occurred_at'] ?? null,
            EventSource::Status => $payload['changed_at'] ?? null,
        };

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rulesFor(EventSource $source): array
    {
        return match ($source) {
            EventSource::Forms => [
                'submission_id' => ['required', 'string', 'max:255'],
                'submitted_at' => ['required', 'date'],
                'form_id' => ['required', 'string', 'max:255'],
                'fields' => ['required', 'array'],
            ],
            EventSource::Payments => [
                'payment_id' => ['required', 'string', 'max:255'],
                'occurred_at' => ['required', 'date'],
                'amount' => ['required', 'numeric'],
                'currency' => ['required', 'string', 'size:3'],
                'customer' => ['required', 'array'],
                'status' => ['required', 'string', 'max:100'],
            ],
            EventSource::Status => [
                'notification_id' => ['required', 'string', 'max:255'],
                'entity_id' => ['required', 'string', 'max:255'],
                'state' => ['required', 'string', 'max:100'],
                'changed_at' => ['required', 'date'],
                'metadata' => ['sometimes', 'array'],
            ],
        };
    }

    /**
     * @param  mixed  $value
     */
    private function asString(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }
}
