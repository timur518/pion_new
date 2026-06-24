<x-filament-panels::page>

    <div class="space-y-8">


        {{-- Заголовок --}}
        <div>

            <h1 class="text-4xl font-bold tracking-tight text-gray-950 dark:text-white">
                Баллы клиента
            </h1>

        </div>



        {{-- Поиск клиента --}}
        <div
            class="
        rounded-3xl
        border
        border-gray-200
        bg-white
        shadow-sm
        overflow-hidden
        dark:bg-gray-900
        dark:border-gray-700
        "
        >


            <div class="px-8 py-6 border-b border-gray-200 dark:border-gray-700">


                <h2 class="text-2xl font-bold">
                    Поиск клиента
                </h2>


            </div>



            <div class="p-8">


                <label class="block text-lg font-medium mb-3">

                    Поиск по номеру телефона

                </label>



                <div class="max-w-xl">


                    <input

                        type="text"

                        placeholder="+7 (___) ___-__-__"

                        class="
                    w-full
                    rounded-xl
                    border-gray-300
                    px-5
                    py-4
                    text-lg
                    shadow-sm
                    focus:ring-2
                    focus:ring-primary-500
                    "

                    >


                </div>




                <div class="flex gap-4 mt-6">


                    {{-- Найти --}}

                    <button

                        class="
                    rounded-xl
                    bg-yellow-400
                    px-8
                    py-4
                    text-lg
                    font-semibold
                    text-gray-900
                    hover:bg-yellow-500
                    transition
                    "

                    >

                        🔍

                        Найти


                    </button>




                    {{-- QR --}}

                    <button

                        class="
                    rounded-xl
                    border
                    border-gray-300
                    bg-white
                    px-8
                    py-4
                    text-lg
                    font-semibold
                    hover:bg-gray-50
                    transition
                    "

                    >

                        ▦

                        Сканировать QR


                    </button>



                </div>



            </div>



        </div>





        {{-- Баллы клиента --}}
        <div

            class="
        rounded-3xl
        border
        border-gray-200
        bg-white
        shadow-sm
        overflow-hidden
        dark:bg-gray-900
        "

        >



            <div class="px-8 py-6 border-b">


                <h2 class="text-2xl font-bold">

                    Баллы клиента

                </h2>


            </div>





            <div class="p-8 space-y-8">



                {{-- Клиент --}}

                <div

                    class="
                flex
                items-center
                justify-between
                rounded-2xl
                border
                border-blue-200
                bg-blue-50
                px-6
                py-5
                "

                >


                    <div class="flex items-center gap-5">


                        <div

                            class="
                        h-16
                        w-16
                        rounded-full
                        bg-blue-100
                        flex
                        items-center
                        justify-center
                        text-3xl
                        "

                        >

                            👤


                        </div>




                        <div>


                            <div class="text-xl font-bold">

                                Клиент: Иван Иванов

                            </div>



                            <div class="text-gray-500 text-lg">

                                Бонусы клиента

                            </div>


                        </div>



                    </div>




                    <div

                        class="
                    rounded-xl
                    border
                    border-blue-200
                    bg-white
                    px-8
                    py-3
                    text-3xl
                    font-bold
                    text-blue-700
                    "

                    >

                        500 Б


                    </div>



                </div>





                {{-- Списание --}}

                <div class="max-w-xl space-y-5">



                    <label class="text-xl font-semibold block">

                        Введите сумму покупки

                    </label>



                    <div class="flex">


                        <input

                            value="5500"

                            class="
                        flex-1
                        rounded-l-xl
                        border-gray-300
                        px-5
                        py-4
                        text-lg
                        "

                        >



                        <div

                            class="
                        px-6
                        flex
                        items-center
                        border
                        border-l-0
                        rounded-r-xl
                        "

                        >

                            ₽

                        </div>



                    </div>





                    <div class="text-lg">


                        Доступно для списания:


                        <span class="font-bold text-blue-700">

                        500 Б

                    </span>



                    </div>





                    <button


                        class="
                    rounded-xl
                    bg-green-500
                    px-10
                    py-4
                    text-lg
                    font-bold
                    text-white
                    hover:bg-green-600
                    transition
                    "

                    >


                        ✓

                        Списать


                    </button>




                </div>




            </div>



        </div>



    </div>


</x-filament-panels::page>
