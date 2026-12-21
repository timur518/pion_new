<?php

namespace App\Filament\Resources\Users\Pages\Concerns;

use App\Filament\RelationManagers\BonusTransactionsRelationManager;
use App\Filament\Resources\Users\UserResource;
use App\Services\BonusService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ManagesBonusBalance
{
    protected function bonusBalanceSection(bool $showOrderCount = false): Section
    {
        return Section::make('Бонусы')
            ->key('user_bonus')
            ->icon('heroicon-o-wallet')
            ->schema([
                View::make('filament.users.bonus-balance')
                    ->viewData(fn (): array => [
                        'balance' => (int) $this->getRecord()->bonus_balance,
                        'available' => app(BonusService::class)->availableBalance($this->getRecord()),
                        'enabled' => app(BonusService::class)->settings()['enabled'],
                        'canEdit' => UserResource::canEdit($this->getRecord()),
                        'orderCount' => $showOrderCount ? $this->getRecord()->orders()->count() : null,
                    ]),
            ])
            ->footerActions([
                $this->bonusAdjustmentAction(true),
                $this->bonusAdjustmentAction(false),
            ]);
    }

    private function bonusAdjustmentAction(bool $credit): Action
    {
        return Action::make($credit ? 'credit_bonus_points' : 'debit_bonus_points')
            ->label($credit ? 'Начислить баллы' : 'Списать баллы')
            ->icon($credit ? 'heroicon-o-plus' : 'heroicon-o-minus')
            ->color($credit ? 'primary' : 'gray')
            ->button()
            ->authorize(fn (): bool => UserResource::canEdit($this->getRecord()))
            ->disabled(fn (): bool => ! app(BonusService::class)->settings()['enabled'])
            ->modalHeading($credit ? 'Начисление бонусных баллов' : 'Списание бонусных баллов')
            ->modalSubmitActionLabel($credit ? 'Начислить' : 'Списать')
            ->schema([
                TextInput::make('points')->label('Количество баллов')
                    ->integer()->minValue(1)->maxValue(2147483647)->required(),
                Textarea::make('reason')->label('Причина')
                    ->rows(2)->maxLength(500)->required()
                    ->helperText('Причина появится в истории бонусных операций.'),
                Hidden::make('request_id')->default(fn (): string => (string) Str::uuid())->rule('uuid')->required(),
            ])
            ->action(function (array $data, Action $action) use ($credit): void {
                $customer = UserResource::getEloquentQuery()->findOrFail($this->getRecord()->getKey());
                abort_unless(UserResource::canEdit($customer), 403);

                $actor = auth()->user();
                $key = "manual:{$customer->id}:{$actor->id}:{$data['request_id']}";

                try {
                    app(BonusService::class)->adjustManually($customer, $actor, ($credit ? 1 : -1) * (int) $data['points'], $data['reason'], $key);
                } catch (ValidationException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();
                    $action->halt();
                }

                $this->getRecord()->refresh();
                $this->dispatch('bonus-balance-updated')->to(BonusTransactionsRelationManager::class);
                Notification::make()->title($credit ? 'Баллы начислены' : 'Баллы списаны')->success()->send();
            });
    }
}
