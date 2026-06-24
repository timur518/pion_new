<x-filament-panels::page>

    <div class="space-y-6 max-w-4xl">


        {{-- Поиск клиента --}}
        <x-filament::section>

            <x-slot name="heading">
                Поиск клиента
            </x-slot>


            <div class="space-y-5">


                <div>

                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-2">
                        Поиск по номеру телефона
                    </label>


                    <div class="flex flex-col md:flex-row gap-3">


                        <div class="flex-1">

                            <input
                                type="text"
                                placeholder="+7 (___) ___-__-__"
                                class="
                                    w-full
                                    rounded-xl
                                    border-gray-300
                                    dark:border-gray-700
                                    dark:bg-gray-900
                                    px-4
                                    py-3
                                    text-base
                                    shadow-sm
                                    focus:border-primary-500
                                    focus:ring-primary-500
                                "
                            >

                        </div>



                        <x-filament::button
                            size="lg"
                        >

                            Найти

                        </x-filament::button>



                        <x-filament::button
                            size="lg"
                            color="gray"
                            icon="heroicon-o-qr-code"
                        >

                            Сканировать QR

                        </x-filament::button>


                    </div>


                </div>


            </div>


        </x-filament::section>




        {{-- Карточка клиента --}}
        <x-filament::section>


            <x-slot name="heading">
                Баллы клиента
            </x-slot>



            <div class="grid gap-5">



                {{-- Клиент --}}
                <div
                    class="
                    rounded-2xl
                    border
                    border-gray-200
                    dark:border-gray-700
                    bg-white
                    dark:bg-gray-900
                    p-6
                    "
                >


                    <div class="flex items-center justify-between">


                        <div>


                            <div class="text-sm text-gray-500">
                                Клиент
                            </div>


                            <div class="text-xl font-semibold mt-1">
                                Иван Иванов
                            </div>


                        </div>



                        <div class="text-right">


                            <div class="text-sm text-gray-500">
                                Баланс
                            </div>


                            <div
                                class="
                                text-3xl
                                font-bold
                                text-primary-600
                                "
                            >

                                500 Б

                            </div>


                        </div>


                    </div>


                </div>





                {{-- Списание --}}
                <div
                    class="
                    rounded-2xl
                    border
                    border-gray-200
                    dark:border-gray-700
                    bg-white
                    dark:bg-gray-900
                    p-6
                    space-y-5
                    "
                >



                    <div>


                        <label class="block text-sm font-medium mb-2">

                            Введите сумму покупки

                        </label>


                        <div class="relative">


                            <input
                                type="number"
                                value="5500"
                                class="
                                w-full
                                rounded-xl
                                border-gray-300
                                dark:border-gray-700
                                dark:bg-gray-900
                                px-4
                                py-3
                                pr-12
                                text-lg
                                "
                            >


                            <span
                                class="
                                absolute
                                right-4
                                top-1/2
                                -translate-y-1/2
                                text-gray-500
                                "
                            >

                                ₽

                            </span>


                        </div>


                    </div>




                    <div
                        class="
                        rounded-xl
                        bg-gray-50
                        dark:bg-gray-800
                        px-4
                        py-3
                        "
                    >

                        <span class="text-gray-600 dark:text-gray-300">

                            Доступно для списания:

                        </span>


                        <span class="font-bold">

                            500 Б

                        </span>


                    </div>





                    <x-filament::button

                        size="lg"

                        color="success"

                        icon="heroicon-o-check"

                    >

                        Списать

                    </x-filament::button>



                </div>



            </div>



        </x-filament::section>



    </div>


</x-filament-panels::page>
