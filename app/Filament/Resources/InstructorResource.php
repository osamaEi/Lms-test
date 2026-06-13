<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InstructorResource\Pages;
use App\Filament\Resources\InstructorResource\RelationManagers\PayoutsRelationManager;
use App\Models\Instructor;
use App\Models\LedgerEntry;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Read-only view of each instructor's money: their current balance and their
 * payout history. No create/edit/delete — this panel reports on the ledger,
 * it never mutates it (all money movement goes through the actions/jobs).
 */
class InstructorResource extends Resource
{
    protected static ?string $model = Instructor::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Instructor Balances';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->toggleable(),

                // Balance is derived from the ledger (SUM of all entries),
                // never stored — so it can never drift from the source of truth.
                Tables\Columns\TextColumn::make('balance')
                    ->label('Current Balance')
                    ->money('USD', divideBy: 100)
                    ->state(fn (Instructor $record): int => $record->balanceCents())
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                        ->withSum(['ledgerEntries as balance_sum'], 'amount_cents')
                        ->orderBy('balance_sum', $direction)),

                Tables\Columns\TextColumn::make('paid_total')
                    ->label('Total Paid Out')
                    ->money('USD', divideBy: 100)
                    ->state(fn (Instructor $record): int => abs((int) LedgerEntry::query()
                        ->where('owner_type', LedgerEntry::OWNER_INSTRUCTOR)
                        ->where('owner_id', $record->id)
                        ->where('type', LedgerEntry::TYPE_PAYOUT)
                        ->sum('amount_cents'))),
            ])
            ->defaultSort('name')
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PayoutsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstructors::route('/'),
            'view' => Pages\ViewInstructor::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
