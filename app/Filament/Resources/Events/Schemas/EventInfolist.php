<?php

namespace App\Filament\Resources\Events\Schemas;

use Filament\Infolists;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EventInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Overview')
                    ->columns(2)
                    ->schema([
                        Infolists\Components\TextEntry::make('event_uuid')
                            ->label('Event UUID')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('source')->badge(),
                        Infolists\Components\TextEntry::make('external_event_id')
                            ->label('External ID'),
                        Infolists\Components\TextEntry::make('status')->badge(),
                        Infolists\Components\TextEntry::make('score'),
                        Infolists\Components\TextEntry::make('routing_lane')->badge(),
                        Infolists\Components\TextEntry::make('occurred_at')->dateTime(),
                        Infolists\Components\TextEntry::make('received_at')->dateTime(),
                    ]),
                Section::make('Payload and Results')
                    ->schema([
                        Infolists\Components\TextEntry::make('raw_payload')
                            ->label('Raw Payload')
                            ->formatStateUsing(static fn (mixed $state): string => json_encode($state, JSON_PRETTY_PRINT) ?: '{}')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('normalized_payload')
                            ->label('Normalized Payload')
                            ->formatStateUsing(static fn (mixed $state): string => json_encode($state, JSON_PRETTY_PRINT) ?: '{}')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('enrichment_payload')
                            ->label('Enrichment Result')
                            ->formatStateUsing(static fn (mixed $state): string => json_encode($state, JSON_PRETTY_PRINT) ?: '{}')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('score_breakdown')
                            ->label('Score Breakdown')
                            ->formatStateUsing(static fn (mixed $state): string => json_encode($state, JSON_PRETTY_PRINT) ?: '[]')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('error_details')
                            ->label('Error Details')
                            ->formatStateUsing(static fn (mixed $state): string => json_encode($state, JSON_PRETTY_PRINT) ?: '{}')
                            ->columnSpanFull(),
                    ]),
                Section::make('State History')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('stateTransitions')
                            ->schema([
                                Infolists\Components\TextEntry::make('from_status')
                                    ->label('From'),
                                Infolists\Components\TextEntry::make('to_status')
                                    ->label('To'),
                                Infolists\Components\TextEntry::make('reason'),
                                Infolists\Components\TextEntry::make('transitioned_at')
                                    ->dateTime(),
                            ])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
