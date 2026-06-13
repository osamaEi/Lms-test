<?php

namespace App\Filament\Resources\InstructorResource\RelationManagers;

use App\Models\Payout;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Read-only payout history for an instructor: every payout, its status, amount
 * and provider reference. No create/edit/delete — payouts are produced by the
 * payout job, never by hand here.
 */
class PayoutsRelationManager extends RelationManager
{
    protected static string $relationship = 'payouts';

    protected static ?string $title = 'Payout History';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('period')
                    ->sortable(),

                Tables\Columns\TextColumn::make('amount_cents')
                    ->label('Amount')
                    ->money('USD', divideBy: 100)
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Payout::STATUS_PAID => 'success',
                        Payout::STATUS_FAILED => 'danger',
                        Payout::STATUS_IN_DOUBT => 'warning',
                        Payout::STATUS_PROCESSING => 'info',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('provider_reference')
                    ->label('Provider Ref')
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('attempts')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
