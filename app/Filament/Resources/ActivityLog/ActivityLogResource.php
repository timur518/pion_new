<?php

namespace App\Filament\Resources\ActivityLog;

use App\Filament\Resources\ActivityLog\Pages\ListActivities;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use MrAdder\FilamentLogger\Resources\ActivityResource\Pages\ViewActivity;
use MrAdder\FilamentLogger\Resources\ActivityResource\Support\ActivityResourceTableOptions;
use MrAdder\FilamentLogger\Resources\ActivityResourceV4;

class ActivityLogResource extends ActivityResourceV4
{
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
            TextColumn::make('log_name')
                ->badge()
                ->colors(ActivityResourceTableOptions::logNameColors())
                ->label(static::resourceLabel('type'))
                ->formatStateUsing(fn (?string $state): string => static::formatTitleCaseState($state))
                ->sortable(),

            TextColumn::make('event')
                ->label(static::resourceLabel('event'))
                ->sortable(),

            TextColumn::make('properties.risk')
                ->label('Риск')
                ->badge()
                ->toggleable()
                ->color(fn (?string $state): string => match ($state) {
                    'high' => 'danger',
                    'medium' => 'warning',
                    default => 'gray',
                })
                ->formatStateUsing(fn (?string $state): string => match ($state) {
                    'high' => 'Высокий',
                    'medium' => 'Средний',
                    'low' => 'Низкий',
                    default => '-',
                }),

            TextColumn::make('description')
                ->label(static::resourceLabel('description'))
                ->toggleable()
                ->toggledHiddenByDefault()
                ->wrap(),

            TextColumn::make('subject_type')
                ->label(static::resourceLabel('subject'))
                ->formatStateUsing(fn ($state, Model $record): string => static::formatSubjectState($state, $record)),

            TextColumn::make('causer.name')
                ->label(static::resourceLabel('user')),

            TextColumn::make('created_at')
                ->label(static::resourceLabel('logged_at'))
                ->dateTime(static::defaultDateTimeFormat(), config('app.timezone'))
                ->sortable(),
        ];
    }
}
