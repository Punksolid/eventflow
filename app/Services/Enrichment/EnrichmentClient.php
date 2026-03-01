<?php

namespace App\Services\Enrichment;

use App\Models\Event;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class EnrichmentClient
{
    /**
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function enrich(Event $event): array
    {
        $response = Http::baseUrl((string) config('services.enrichment.base_url'))
            ->timeout((int) config('services.enrichment.timeout_seconds'))
            ->retry(
                (int) config('services.enrichment.retries'),
                function (int $attempt): int {
                    return (int) config('services.enrichment.backoff_ms') * ($attempt ** 2);
                },
                function (\Exception $exception): bool {
                    if ($exception instanceof ConnectionException) {
                        return true;
                    }

                    if ($exception instanceof RequestException) {
                        $status = $exception->response->status();

                        return $status === 429 || $status >= 500;
                    }

                    return false;
                },
            )
            ->post((string) config('services.enrichment.path'), [
                'event_uuid' => $event->event_uuid,
                'source' => $event->source?->value,
                'external_event_id' => $event->external_event_id,
                'normalized_payload' => $event->normalized_payload ?? [],
            ]);

        return $response->throw()->json();
    }
}
