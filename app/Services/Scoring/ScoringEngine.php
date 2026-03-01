<?php

namespace App\Services\Scoring;

use App\Enums\ScoringOperator;
use App\Models\Event;
use App\Models\ScoringRule;

class ScoringEngine
{
    /**
     * @return array{score: int, breakdown: list<array{name: string, field: string, operator: string, value: string, points: int}>}
     */
    public function score(Event $event): array
    {
        $rules = ScoringRule::query()
            ->where('is_active', true)
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        $context = $this->buildContext($event);
        $score = 0;
        $breakdown = [];

        foreach ($rules as $rule) {
            $candidate = data_get($context, $rule->field);
            $matches = $this->matches($rule->operator, $candidate, $rule->value);

            if (! $matches) {
                continue;
            }

            $score += $rule->points;

            $breakdown[] = [
                'name' => $rule->name,
                'field' => $rule->field,
                'operator' => $rule->operator->value,
                'value' => $rule->value,
                'points' => $rule->points,
            ];
        }

        return [
            'score' => max(0, min(100, $score)),
            'breakdown' => $breakdown,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContext(Event $event): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $event->normalized_payload ?? [];

        /** @var array<string, mixed> $enrichment */
        $enrichment = $event->enrichment_payload ?? [];

        return [
            'source' => $event->source?->value,
            'normalized' => $normalized,
            'enrichment' => $enrichment,
            'event_type' => data_get($normalized, 'event_type'),
            'subject_id' => data_get($normalized, 'subject_id'),
            'subject_email' => data_get($normalized, 'subject_email'),
            'amount_cents' => data_get($normalized, 'amount_cents'),
        ];
    }

    /**
     * @param  mixed  $candidate
     */
    private function matches(ScoringOperator $operator, mixed $candidate, string $ruleValue): bool
    {
        return match ($operator) {
            ScoringOperator::Contains => is_string($candidate) && str_contains(
                strtolower($candidate),
                strtolower($ruleValue),
            ),
            ScoringOperator::Equals => (string) $candidate === $ruleValue,
            ScoringOperator::GreaterThan => is_numeric($candidate) && (float) $candidate > (float) $ruleValue,
            ScoringOperator::LessThan => is_numeric($candidate) && (float) $candidate < (float) $ruleValue,
            ScoringOperator::In => in_array(
                (string) $candidate,
                array_map('trim', explode(',', $ruleValue)),
                true,
            ),
        };
    }
}
