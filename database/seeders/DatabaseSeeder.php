<?php

namespace Database\Seeders;

use App\Enums\ScoringOperator;
use App\Models\ScoringRule;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        ScoringRule::query()->insert([
            [
                'name' => 'Prioritize payment events',
                'field' => 'source',
                'operator' => ScoringOperator::Equals->value,
                'value' => 'payments',
                'points' => 40,
                'priority' => 10,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Boost high risk profiles',
                'field' => 'enrichment.profile.risk_band',
                'operator' => ScoringOperator::Equals->value,
                'value' => 'high',
                'points' => 30,
                'priority' => 20,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Penalize low success rates',
                'field' => 'enrichment.signals.historical_success_rate',
                'operator' => ScoringOperator::LessThan->value,
                'value' => '50',
                'points' => -20,
                'priority' => 30,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
