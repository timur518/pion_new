<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

use \BezhanSalleh\FilamentShield\Traits\HasPageShield;

class CustomerBonus extends Page
{

    protected string $view = 'filament.pages.customer-bonus';


    protected static ?string $navigationLabel = 'Страница клиента';


    protected static ?string $title = 'Страница клиента';


    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-user-circle';


    protected static string|null|\UnitEnum $navigationGroup = 'Бонусная система';



    /**
     * Данные для примера
     */
    public function getViewData(): array
    {
        return [

            'customer' => [

                'name' => 'Иванов Иван',

                'phone' => '+7(927)443-34-99',

                'email' => 'info@site.ru',

                'city' => 'Казань',

            ],


            'summary' => [

                'balance' => 555,

                'spent' => 1200,

                'orders' => 6,

            ],



            'history' => [

                [

                    'id' => 1,

                    'date' => '24.06.2026 12:40',

                    'type' => 'Начисление',

                    'reason' => 'Оффлайн продажа №123123',

                    'location' => 'Островского 35',

                    'amount' => '+300 Б',


                ],

                [

                    'id' => 1,

                    'date' => '24.06.2026 12:40',

                    'type' => 'Начисление',

                    'reason' => 'Заказ №4521',

                    'location' => 'Сайт',

                    'amount' => '+300 Б',

                ],

                [

                    'id' => 2,

                    'date' => '22.06.2026 15:20',

                    'type' => 'Списание',

                    'reason' => 'Оффлайн продажа',

                    'location' => 'Островского 35',

                    'amount' => '-150 Б',

                ],


            ],


        ];

    }


}
