<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Models\City;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Статья')
                    ->schema([
                        TextInput::make('title')
                            ->label('Название статьи')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $state, callable $set, ?string $operation) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug($state));
                                }
                            })
                            ->validationMessages([
                                'required' => 'Введите название статьи',
                            ]),
                        FileUpload::make('image')
                            ->label('Обложка статьи')
                            ->image()
                            ->disk('public')
                            ->directory('articles')
                            ->visibility('public')
                            ->imageEditor()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                            ->imagePreviewHeight('250')
                            ->optimize('webp', 85)
                            ->maxImageWidth(1200)
                            ->helperText('Изображение обложки статьи'),
                        RichEditor::make('content')
                            ->label('Текст статьи')
                            ->required()
                            ->columnSpanFull()
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('articles/content')
                            ->validationMessages([
                                'required' => 'Введите текст статьи',
                            ]),
                        TextInput::make('tags')
                            ->label('Теги')
                            ->helperText('Укажите теги через запятую.'),
                    ]),

                Section::make('Настройки')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Активна')
                            ->default(false),
                        Select::make('city_id')
                            ->label('Город')
                            ->options(function () {
                                $user = Auth::user();
                                if ($user && $user->hasRole('city_admin') && $user->city_id) {
                                    return City::where('id', $user->city_id)->pluck('name', 'id');
                                }
                                return City::where('is_active', true)->orderBy('sort_order')->pluck('name', 'id');
                            })
                            ->preload()
                            ->searchable()
                            ->default(function () {
                                $user = Auth::user();
                                if ($user && $user->hasRole('city_admin') && $user->city_id) {
                                    return $user->city_id;
                                }
                                return null;
                            })
                            ->disabled(function () {
                                $user = Auth::user();
                                return $user && $user->hasRole('city_admin') && $user->city_id;
                            })
                            ->dehydrated()
                            ->helperText('Оставьте пустым для отображения во всех городах'),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('URL-идентификатор статьи (генерируется автоматически)')
                            ->validationMessages([
                                'required' => 'Введите slug',
                                'unique' => 'Такой slug уже существует',
                            ]),
                    ])
                    ->columns(1),
            ]);
    }
}
