<?php

namespace App\Filament\RelationManagers;

use App\Enums\BonusOperation;
use App\Enums\BonusTransactionStatus;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\BonusService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
        return $table
            ->heading($this->getOwnerRecord() instanceof User ? 'История бонусных операций' : 'Бонусные операции')
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Бонусных операций пока нет')
            ->columns([
                TextColumn::make('id')->label('ID'),
                TextColumn::make('operation')->label('Операция')
                    ->formatStateUsing(fn (BonusOperation $state): string => $state->label()),
                TextColumn::make('points')->label('Баллы'),
                TextColumn::make('reason')->label('Основание')->wrap(),
                TextColumn::make('order.order_number')->label('Заказ')->placeholder('—'),
                TextColumn::make('store.address')->label('Локация')->placeholder('—'),
                TextColumn::make('actor.name')->label('Администратор')->placeholder('—'),
                TextColumn::make('status')->label('Статус')->badge()
                    ->formatStateUsing(fn (BonusTransactionStatus $state): string => $state->label()),
                TextColumn::make('reversal_delta')->label('Возврат / отзыв')->placeholder('—')
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? '—' : (string) $state),
                TextColumn::make('created_at')->label('Дата и время')->dateTime('d.m.Y H:i:s'),
            ])
            ->headerActions($this->getOwnerRecord() instanceof User ? [
                $this->adjustmentAction(true),
                $this->adjustmentAction(false),
            ] : []);
    }

    private function adjustmentAction(bool $credit): Action
    {
        return Action::make($credit ? 'credit_bonus_points' : 'debit_bonus_points')
            ->label($credit ? 'Начислить баллы' : 'Списать баллы')
            ->authorize(fn (): bool => $this->canAdjustBalance())
            ->schema([
                TextInput::make('points')->label('Баллы')->integer()->minValue(1)->maxValue(2147483647)->required(),
                Textarea::make('reason')->label('Причина')->rows(2)->maxLength(500)->required(),
                Hidden::make('request_id')->default(fn (): string => (string) Str::uuid())->rule('uuid')->required(),
            ])
            ->action(function (array $data, Action $action) use ($credit): void {
                abort_unless($this->canAdjustBalance(), 403);

                $customer = $this->getOwnerRecord();
                $actor = auth()->user();
                $key = "manual:{$customer->id}:{$actor->id}:{$data['request_id']}";

                try {
                    app(BonusService::class)->adjustManually($customer, $actor, ($credit ? 1 : -1) * (int) $data['points'], $data['reason'], $key);
                } catch (ValidationException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title($credit ? 'Баллы начислены' : 'Баллы списаны')->success()->send();
                $this->dispatch('bonus-balance-updated');
            });
    }

    private function canAdjustBalance(): bool
    {
        $customer = $this->getOwnerRecord();

        return $customer instanceof User
            && UserResource::getEloquentQuery()->whereKey($customer)->exists()
            && UserResource::canEdit($customer)
            && app(BonusService::class)->settings()['enabled'];
    }
}
