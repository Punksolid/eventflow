<?php

namespace App\Http\Controllers\Api;

use App\Enums\EventSource;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IngestWebhookRequest;
use App\Jobs\NormalizeEventJob;
use App\Models\Event;
use App\Services\Webhooks\SourcePayloadValidator;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class WebhookIngestionController extends Controller
{
    public function __invoke(
        IngestWebhookRequest $request,
        SourcePayloadValidator $sourcePayloadValidator
    ): JsonResponse
    {
        $source = EventSource::from($request->validated('source'));
        /** @var array<string, mixed> $payload */
        $payload = $request->validated('payload');
        $payloadHash = $this->hashPayload($payload);
        $externalEventId = $sourcePayloadValidator->extractExternalEventId($source, $payload);
        $occurredAt = $sourcePayloadValidator->extractOccurredAt($source, $payload);

        $existingEvent = $this->resolveDuplicate($source, $externalEventId, $payloadHash);

        if ($existingEvent !== null) {
            return response()->json([
                'accepted' => true,
                'duplicate' => true,
                'event_id' => $existingEvent->event_uuid,
            ]);
        }

        try {
            $event = Event::query()->create([
                'event_uuid' => (string) Str::uuid(),
                'source' => $source,
                'external_event_id' => $externalEventId,
                'payload_hash' => $payloadHash,
                'status' => EventStatus::Received,
                'score' => null,
                'routing_lane' => null,
                'occurred_at' => $occurredAt,
                'received_at' => now(),
                'raw_payload' => $payload,
                'normalized_payload' => null,
                'enrichment_payload' => null,
                'score_breakdown' => null,
                'error_details' => null,
            ]);

            $event->stateTransitions()->create([
                'from_status' => null,
                'to_status' => EventStatus::Received->value,
                'reason' => 'ingested',
                'metadata' => null,
                'transitioned_at' => now(),
            ]);
        } catch (QueryException) {
            $event = $this->resolveDuplicate($source, $externalEventId, $payloadHash);

            if ($event === null) {
                throw new \RuntimeException('Event creation failed unexpectedly.');
            }

            return response()->json([
                'accepted' => true,
                'duplicate' => true,
                'event_id' => $event->event_uuid,
            ]);
        }

        NormalizeEventJob::dispatch($event->id)->onQueue((string) config('eventflow.queues.pipeline'));

        return response()->json([
            'accepted' => true,
            'duplicate' => false,
            'event_id' => $event->event_uuid,
        ]);
    }

    private function resolveDuplicate(EventSource $source, ?string $externalEventId, string $payloadHash): ?Event
    {
        return Event::query()
            ->where('source', $source)
            ->when(
                $externalEventId !== null,
                fn ($query) => $query->where('external_event_id', $externalEventId),
                fn ($query) => $query->where('payload_hash', $payloadHash),
            )
            ->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hashPayload(array $payload): string
    {
        try {
            return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        } catch (\JsonException) {
            return hash('sha256', serialize($payload));
        }
    }
}
