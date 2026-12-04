<?php

namespace App\Filament\Resources\ActivityLog;

use App\Filament\Resources\ActivityLog\Pages\ListActivities;
use App\Filament\Resources\ActivityLog\Pages\ViewActivity;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\PromoCodes\PromoCodeResource;
use App\Filament\Resources\Stores\StoreResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Store;
use App\Support\Logger\ActivityDiffTranslator;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use MrAdder\FilamentLogger\Resources\ActivityResourceV4;

class ActivityLogResource extends ActivityResourceV4
{
    public static function canAccess(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return (auth()->user()?->hasRole('super_admin') ?? false) && parent::canViewAny();
    }

    public static function canView(Model $record): bool
    {
        if (auth()->user()?->hasRole('super_admin')) {
            return parent::canView($record);
        }

        if (! auth()->check()) {
            return false;
        }

        $resource = match ($record->subject_type) {
            (new Order)->getMorphClass() => OrderResource::class,
            (new Product)->getMorphClass() => ProductResource::class,
            (new PromoCode)->getMorphClass() => PromoCodeResource::class,
            (new Store)->getMorphClass() => StoreResource::class,
            default => null,
        };

        if ($resource === null) {
            return false;
        }

        $subject = $resource::getEloquentQuery()->find($record->subject_id);

        return $subject !== null
            && ($resource::canView($subject) || $resource::canEdit($subject))
            && $subject->changeHistory()->whereKey($record->getKey())->exists();
    }

    protected static ?string $label = 'Журнал активности';

    protected static ?string $slug = 'activity-logs';

    public static function getLabel(): string
    {
        return 'Запись активности';
    }

    public static function getPluralLabel(): string
    {
        return 'Журнал активности';
    }

    public static function getNavigationLabel(): string
    {
        return 'Журнал активности';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Журнал';
    }

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-clipboard-document-list';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
            'view' => ViewActivity::route('/{record}'),
        ];
    }

    protected static function getTableColumns(): array
    {
        return [
            TextColumn::make('causer.name')
                ->label(static::resourceLabel('user') . ' / ' . static::resourceLabel('type'))
                ->formatStateUsing(function (?string $state, Model $record): string {
                    $user = $state ?: '-';
                    $type = static::formatTitleCaseState($record->log_name);

                    return $user . ' · ' . $type;
                })
                ->sortable(),

            TextColumn::make('subject_type')
                ->label(static::resourceLabel('subject') . ' / ' . static::resourceLabel('event'))
                ->formatStateUsing(function ($state, Model $record): string {
                    $subject = static::formatSubjectState($state, $record);
                    $event = ActivityDiffTranslator::translateEvent($record->event);

                    return $subject . ' · ' . $event;
                })
                ->sortable(),

            TextColumn::make('description')
                ->label(static::resourceLabel('description'))
                ->formatStateUsing(fn (?string $state): string => $state ? ActivityDiffTranslator::translateDescription($state) : '-')
                ->wrap(),

            TextColumn::make('created_at')
                ->label(static::resourceLabel('logged_at'))
                ->dateTime(static::defaultDateTimeFormat(), config('app.timezone'))
                ->sortable(),
        ];
    }

    protected static function getInfolistEntries(): array
    {
        return [
            TextEntry::make('causer.name')
                ->label(static::resourceLabel('user'))
                ->placeholder('-'),

            TextEntry::make('subject_type')
                ->label(static::resourceLabel('subject'))
                ->formatStateUsing(fn ($state, Model $record): string => static::formatSubjectState($state, $record)),

            TextEntry::make('description')
                ->label(static::resourceLabel('description'))
                ->columnSpanFull()
                ->copyable()
                ->prose()
                ->formatStateUsing(fn (?string $state): string => $state ? ActivityDiffTranslator::translateDescription($state) : '-'),

            static::makeBadgeTextEntry('log_name', 'type'),

            static::makeBadgeTextEntry('event', 'event'),

            TextEntry::make('created_at')
                ->label(static::resourceLabel('logged_at'))
                ->dateTime(static::defaultDateTimeFormat(), config('app.timezone')),
        ];
    }

    protected static function formatSubjectState(?string $state, Model $record): string
    {
        if (! $state) {
            return '-';
        }

        return ActivityDiffTranslator::translateModel($state) . ' #' . $record->subject_id;
    }
}
