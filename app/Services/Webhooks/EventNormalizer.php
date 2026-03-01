<?php

namespace App\Services\Webhooks;

use App\Enums\EventSource;
use Illuminate\Support\Carbon;

class EventNormalizer
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     external_event_id: ?string,
     *     occurred_at: ?string,
     *     event_type: string,
     *     subject_id: ?string,
     *     subject_email: ?string,
     *     amount_cents: ?int,
     *     normalized_payload: array<string, mixed>
     * }
     */
    public function normalize(EventSource $source, array $payload): array
    {
        return match ($source) {
            EventSource::Forms => $this->normalizeFormPayload($payload),
            EventSource::Payments => $this->normalizePaymentPayload($payload),
            EventSource::Status => $this->normalizeStatusPayload($payload),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     external_event_id: ?string,
     *     occurred_at: ?string,
     *     event_type: string,
     *     subject_id: ?string,
     *     subject_email: ?string,
     *     amount_cents: ?int,
     *     normalized_payload: array<string, mixed>
     * }
     */
    private function normalizeFormPayload(array $payload): array
    {
        return [
            'external_event_id' => $this->stringOrNull($payload['submission_id'] ?? null),
            'occurred_at' => $this->dateToIsoString($payload['submitted_at'] ?? null),
            'event_type' => 'form_submission',
            'subject_id' => $this->stringOrNull($payload['form_id'] ?? null),
            'subject_email' => $this->stringOrNull(data_get($payload, 'fields.email')),
            'amount_cents' => null,
            'normalized_payload' => [
                'form_id' => $payload['form_id'] ?? null,
                'fields' => $payload['fields'] ?? [],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     external_event_id: ?string,
     *     occurred_at: ?string,
     *     event_type: string,
     *     subject_id: ?string,
     *     subject_email: ?string,
     *     amount_cents: ?int,
     *     normalized_payload: array<string, mixed>
     * }
     */
    private function normalizePaymentPayload(array $payload): array
    {
        $amount = is_numeric($payload['amount'] ?? null) ? (float) $payload['amount'] : null;

        return [
            'external_event_id' => $this->stringOrNull($payload['payment_id'] ?? null),
            'occurred_at' => $this->dateToIsoString($payload['occurred_at'] ?? null),
            'event_type' => 'payment_notification',
            'subject_id' => $this->stringOrNull(data_get($payload, 'customer.id')),
            'subject_email' => $this->stringOrNull(data_get($payload, 'customer.email')),
            'amount_cents' => $amount === null ? null : (int) round($amount * 100),
            'normalized_payload' => [
                'status' => $payload['status'] ?? null,
                'currency' => $payload['currency'] ?? null,
                'customer' => $payload['customer'] ?? [],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     external_event_id: ?string,
     *     occurred_at: ?string,
     *     event_type: string,
     *     subject_id: ?string,
     *     subject_email: ?string,
     *     amount_cents: ?int,
     *     normalized_payload: array<string, mixed>
     * }
     */
    private function normalizeStatusPayload(array $payload): array
    {
        return [
            'external_event_id' => $this->stringOrNull($payload['notification_id'] ?? null),
            'occurred_at' => $this->dateToIsoString($payload['changed_at'] ?? null),
            'event_type' => 'status_update',
            'subject_id' => $this->stringOrNull($payload['entity_id'] ?? null),
            'subject_email' => null,
            'amount_cents' => null,
            'normalized_payload' => [
                'state' => $payload['state'] ?? null,
                'metadata' => $payload['metadata'] ?? [],
            ],
        ];
    }

    /**
     * @param  mixed  $value
     */
    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }

    /**
     * @param  mixed  $value
     */
    private function dateToIsoString(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toIso8601String();
        } catch (\Throwable) {
            return null;
        }
    }
}
