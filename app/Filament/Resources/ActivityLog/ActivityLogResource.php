<?php

namespace App\Filament\Resources\ActivityLog;

use App\Filament\Resources\ActivityLog\Pages\ListActivities;
use App\Support\Logger\ActivityDiffTranslator;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use MrAdder\FilamentLogger\Resources\ActivityResource\Pages\ViewActivity;
use MrAdder\FilamentLogger\Resources\ActivityResource\Support\ActivityResourceTableOptions;
use MrAdder\FilamentLogger\Resources\ActivityResourceV4;

class ActivityLogResource extends ActivityResourceV4
{
    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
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
                ->label(static::resourceLabel('user')),

            TextColumn::make('log_name')
                ->badge()
                ->colors(ActivityResourceTableOptions::logNameColors())
                ->label(static::resourceLabel('type'))
                ->formatStateUsing(fn (?string $state): string => static::formatTitleCaseState($state))
                ->sortable(),

            TextColumn::make('properties.source')
                ->label(static::resourceLabel('source'))
                ->badge()
                ->formatStateUsing(fn (?string $state): string => $state ? ActivityDiffTranslator::translateField($state) : '-'),

            TextColumn::make('subject_type')
                ->label(static::resourceLabel('subject'))
                ->formatStateUsing(fn ($state, Model $record): string => static::formatSubjectState($state, $record)),

            TextColumn::make('event')
                ->label(static::resourceLabel('event'))
                ->formatStateUsing(fn (?string $state): string => ActivityDiffTranslator::translateEvent($state))
                ->sortable(),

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

            TextEntry::make('properties.source')
                ->label(static::resourceLabel('source'))
                ->badge()
                ->formatStateUsing(fn (?string $state): string => $state ? ActivityDiffTranslator::translateField($state) : '-'),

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
