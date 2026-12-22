<?php

namespace App\Filament\RelationManagers;

use App\Enums\BonusOperation;
use App\Enums\BonusTransactionStatus;
use App\Models\BonusTransaction;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

class BonusTransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'bonusTransactions';

    protected static ?string $title = 'Бонусные операции';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $resource = $pageClass::getResource();

        return $resource::canView($ownerRecord) || $resource::canEdit($ownerRecord);
    }

    public function table(Table $table): Table
    {
        $isUserHistory = $this->getOwnerRecord() instanceof User;

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $isUserHistory ? $query->with('actor') : $query)
            ->heading($isUserHistory ? 'История бонусных операций' : 'Бонусные операции')
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Бонусных операций пока нет')
            ->columns([
                TextColumn::make('id')->label('ID'),
                TextColumn::make('operation')->label('Операция')
                    ->formatStateUsing(fn (BonusOperation $state): string => $state->label())
                    ->description(fn (BonusTransaction $record): ?string => $isUserHistory
                        && in_array($record->operation, [BonusOperation::ManualCredit, BonusOperation::ManualDebit], true)
                            ? $record->actor?->name
                            : null),
                TextColumn::make('points')->label('Баллы'),
                TextColumn::make('reason')->label('Основание')->wrap(),
                TextColumn::make('order.order_number')->label('Заказ')->placeholder('—'),
                TextColumn::make('store.address')->label('Локация')->placeholder('—'),
                TextColumn::make('actor.name')->label('Администратор')->placeholder('—')->visible(! $isUserHistory),
                TextColumn::make('status')->label('Статус')->badge()
                    ->formatStateUsing(fn (BonusTransactionStatus $state): string => $state->label())
                    ->color(fn (BonusTransactionStatus $state): string => $state->color()),
                TextColumn::make('reversal_delta')->label('Возврат / отзыв')->placeholder('—')->visible(! $isUserHistory)
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? '—' : (string) $state),
                TextColumn::make('created_at')->label('Дата и время')->dateTime('d.m.Y H:i:s'),
            ]);
    }

    #[On('bonus-balance-updated')]
    public function refreshBonusHistory(): void
    {
        $this->flushCachedTableRecords();
    }
}
