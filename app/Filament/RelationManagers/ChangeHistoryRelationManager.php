<?php

namespace App\Filament\RelationManagers;

use App\Filament\Resources\ActivityLog\ActivityLogResource;
use App\Support\Logger\ActivityDiffTranslator;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use MrAdder\FilamentLogger\Support\ActivityChangesFormatter;
use Spatie\Activitylog\Models\Activity;

class ChangeHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'changeHistory';

    protected static ?string $title = 'История изменений';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $resource = $pageClass::getResource();

        return $resource::canView($ownerRecord) || $resource::canEdit($ownerRecord);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(static::$title)
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('История изменений пуста')
            ->columns([
                TextColumn::make('causer.name')
                    ->label('Пользователь')
                    ->placeholder('—'),
                TextColumn::make('description')
                    ->label('Описание')
                    ->formatStateUsing(fn (string $state): string => ActivityDiffTranslator::translateDescription($state))
                    ->tooltip(fn (Activity $record): ?HtmlString => $this->formatChanges($record))
                    ->wrap(),
                TextColumn::make('created_at')
                    ->label('Дата и время')
                    ->dateTime(config('filament-logger.datetime_format'), config('app.timezone')),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Открыть')
                    ->url(fn (Activity $record): string => ActivityLogResource::getUrl('view', ['record' => $record]))
                    ->openUrlInNewTab()
                    ->visible(fn (Activity $record): bool => ActivityLogResource::canView($record)),
            ]);
    }

    private function formatChanges(Activity $activity): ?HtmlString
    {
        $changes = collect(ActivityChangesFormatter::for($activity)['rows'])
            ->filter(fn (array $row): bool => $row['old']['display'] !== $row['new']['display'])
            ->map(function (array $row): string {
                $field = $row['field'];
                $label = ActivityDiffTranslator::translatePropertyPath($field);
                $old = ActivityDiffTranslator::translateValue($field, $row['old']['summary']);
                $new = ActivityDiffTranslator::translateValue($field, $row['new']['summary']);

                return e("{$label}: {$old} → {$new}");
            })
            ->implode('<br>');

        return $changes === '' ? null : new HtmlString($changes);
    }
}
