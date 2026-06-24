<x-filament-panels::page>

    <div class="space-y-6">


        {{-- Поиск клиента --}}
        <x-filament::section>

            <x-slot name="heading">
                Поиск клиента
            </x-slot>


            <div class="space-y-4">


                <div>

                    <label class="text-sm font-medium">
                        Поиск по номеру телефона
                    </label>


                    <div class="flex gap-3 mt-2">


                        <input
                            type="text"
                            placeholder="+7 (___) ___-__-__"
                            class="fi-input block w-full rounded-lg border-gray-300"
                        >


                        <x-filament::button>
                            Найти
                        </x-filament::button>


                        <x-filament::button
                            color="gray"
                            icon="heroicon-o-qr-code"
                        >
                            Сканировать QR
                        </x-filament::button>


                    </div>

                </div>


            </div>


        </x-filament::section>



        {{-- Результат клиента --}}
        <x-filament::section>


            <x-slot name="heading">
                Баллы клиента
            </x-slot>



            <div class="space-y-4">


                {{-- Карточка клиента --}}

                <div
                    class="rounded-xl border p-5 bg-white dark:bg-gray-900"
                >


                    <div class="text-lg font-semibold">
                        Клиент: Иван Иванов
                    </div>


                    <div class="mt-3 text-2xl font-bold">

                        500 Б

                    </div>


                    <div class="text-sm text-gray-500">

                        Бонусы клиента

                    </div>


                </div>




                {{-- Списание --}}

                <div
                    class="rounded-xl border p-5 bg-white dark:bg-gray-900"
                >


                    <div class="space-y-4">


                        <div>


                            <label class="text-sm font-medium">

                                Введите сумму покупки

                            </label>



                            <div class="flex items-center gap-3 mt-2">


                                <input
                                    type="text"
                                    value="5500"
                                    class="fi-input rounded-lg border-gray-300 w-full"
                                >


                                <span>
                                    ₽
                                </span>


                            </div>


                        </div>




                        <div class="text-sm">


                            Доступно для списания:


                            <span class="font-bold">

                                500 Б

                            </span>


                        </div>



                        <x-filament::button
                            color="success"
                            icon="heroicon-o-check"
                        >

                            Списать

                        </x-filament::button>



                    </div>


                </div>



            </div>


        </x-filament::section>



    </div>


</x-filament-panels::page>
