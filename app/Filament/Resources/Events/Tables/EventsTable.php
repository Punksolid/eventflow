<?php

namespace App\Filament\Resources\Events\Tables;

use App\Enums\EventSource;
use App\Enums\EventStatus;
use Filament\Forms;
use Filament\Tables;
use Filament\Actions\ViewAction;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Table;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('received_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('event_uuid')
                    ->label('Event UUID')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('source')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('external_event_id')
                    ->label('External ID')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('score')
                    ->sortable(),
                Tables\Columns\TextColumn::make('routing_lane')
                    ->badge(),
                Tables\Columns\TextColumn::make('occurred_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('received_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('source')
                    ->options(array_combine(EventSource::values(), EventSource::values())),
                Tables\Filters\SelectFilter::make('status')
                    ->options(array_combine(
                        array_map(static fn (EventStatus $status): string => $status->value, EventStatus::cases()),
                        array_map(static fn (EventStatus $status): string => $status->value, EventStatus::cases()),
                    )),
                Tables\Filters\Filter::make('score_range')
                    ->schema([
                        Forms\Components\TextInput::make('score_min')
                            ->label('Min score')
                            ->numeric(),
                        Forms\Components\TextInput::make('score_max')
                            ->label('Max score')
                            ->numeric(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['score_min'] ?? null),
                                fn (Builder $builder) => $builder->where('score', '>=', (int) $data['score_min']),
                            )
                            ->when(
                                filled($data['score_max'] ?? null),
                                fn (Builder $builder) => $builder->where('score', '<=', (int) $data['score_max']),
                            );
                    }),
                Tables\Filters\Filter::make('date_range')
                    ->schema([
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['from'] ?? null),
                                fn (Builder $builder) => $builder->whereDate('received_at', '>=', $data['from']),
                            )
                            ->when(
                                filled($data['until'] ?? null),
                                fn (Builder $builder) => $builder->whereDate('received_at', '<=', $data['until']),
                            );
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
