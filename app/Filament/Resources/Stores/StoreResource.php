<?php

namespace App\Filament\Resources\Stores;

use App\Filament\RelationManagers\ChangeHistoryRelationManager;
use App\Filament\Resources\Stores\Pages\CreateStore;
use App\Filament\Resources\Stores\Pages\EditStore;
use App\Filament\Resources\Stores\Pages\ListStores;
use App\Filament\Resources\Stores\Pages\ViewStore;
use App\Filament\Resources\Stores\Schemas\StoreForm;
use App\Filament\Resources\Stores\Tables\StoresTable;
use App\Models\Store;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class StoreResource extends Resource
{
    protected static ?string $model = Store::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;
    protected static ?string $modelLabel = 'Магазин';
    protected static ?string $pluralModelLabel = 'Магазины';
    protected static ?string $recordTitleAttribute = 'address';
    protected static string|\UnitEnum|null $navigationGroup = 'Магазины';
    protected static ?int $navigationSort = 2;

    /**
     * Фильтрация магазинов по городу для city_admin.
     * city_admin видит только магазины своего города.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        // Если city_admin - показываем только магазины его города
        if ($user && $user->hasRole('city_admin') && $user->city_id) {
            $query->where('city_id', $user->city_id);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return StoreForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StoresTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [ChangeHistoryRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStores::route('/'),
            'create' => CreateStore::route('/create'),
            'edit' => EditStore::route('/{record}/edit'),
            'view' => ViewStore::route('/{record}'),
        ];
    }
}
