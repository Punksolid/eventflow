<?php

namespace App\Filament\Resources\ScoringRules\Schemas;

use App\Enums\ScoringOperator;
use Filament\Forms;
use Filament\Schemas\Schema;

class ScoringRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('field')
                    ->helperText('Examples: source, event_type, normalized.status, enrichment.profile.risk_band')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('operator')
                    ->options(array_combine(ScoringOperator::values(), ScoringOperator::values()))
                    ->required(),
                Forms\Components\TextInput::make('value')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('points')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('priority')
                    ->numeric()
                    ->required()
                    ->default(100),
                Forms\Components\Toggle::make('is_active')
                    ->required()
                    ->default(true),
            ]);
    }
}
