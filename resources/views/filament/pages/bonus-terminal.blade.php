<x-filament-panels::page>

    <div style="
    display:flex;
    flex-direction:column;
    gap:24px;
">



        {{-- Поиск клиента --}}
        <div style="
        background:white;
        border:1px solid #e5e7eb;
        border-radius:16px;
        overflow:hidden;
    ">


            <div style="
            padding:20px 24px;
            border-bottom:1px solid #e5e7eb;
        ">

                <h2 style="
                margin:0;
                font-size:20px;
                font-weight:700;
            ">
                    Поиск клиента
                </h2>

            </div>



            <div style="
            padding:24px;
        ">


                <div style="
                font-size:14px;
                font-weight:600;
                margin-bottom:10px;
            ">
                    Поиск по номеру телефона
                </div>



                <input

                    type="text"

                    placeholder="+7 (___) ___-__-__"

                    style="
                    width:320px;
                    height:42px;
                    padding:0 14px;
                    border-radius:10px;
                    border:1px solid #d1d5db;
                    font-size:14px;
                "

                >




                <div style="
                display:flex;
                gap:10px;
                margin-top:16px;
            ">


                    <button style="
                    height:42px;
                    padding:0 20px;
                    border-radius:10px;
                    border:none;
                    background:#fbbf24;
                    font-weight:600;
                ">

                        🔍 Найти

                    </button>




                    <button style="
                    height:42px;
                    padding:0 20px;
                    border-radius:10px;
                    border:1px solid #d1d5db;
                    background:white;
                    font-weight:600;
                ">

                        ▦ Сканировать QR

                    </button>


                </div>



            </div>


        </div>






        {{-- Баллы клиента --}}
        <div style="
        background:white;
        border:1px solid #e5e7eb;
        border-radius:16px;
        overflow:hidden;
    ">


            <div style="
            padding:20px 24px;
            border-bottom:1px solid #e5e7eb;
        ">


                <h2 style="
                margin:0;
                font-size:20px;
                font-weight:700;
            ">

                    Баллы клиента

                </h2>


            </div>




            <div style="
            padding:24px;
        ">




                {{-- Клиент --}}

                <div style="
                display:flex;
                justify-content:space-between;
                align-items:center;

                padding:16px;

                background:#eff6ff;

                border:1px solid #bfdbfe;

                border-radius:12px;

                margin-bottom:24px;
            ">


                    <div>


                        <div style="
                        font-size:16px;
                        font-weight:700;
                    ">

                            Клиент: Иван Иванов

                        </div>


                        <div style="
                        font-size:14px;
                        color:#6b7280;
                    ">

                            Бонусы клиента

                        </div>


                    </div>



                    <div style="
                    padding:8px 16px;

                    border-radius:10px;

                    background:white;

                    border:1px solid #bfdbfe;

                    font-size:22px;

                    font-weight:700;

                    color:#2563eb;
                ">

                        500 Б

                    </div>



                </div>






                {{-- Списание --}}

                <div style="
                width:380px;
            ">


                    <label style="
                    display:block;
                    font-size:14px;
                    font-weight:600;
                    margin-bottom:8px;
                ">

                        Введите сумму покупки

                    </label>



                    <div style="
                    display:flex;
                ">


                        <input

                            value="5500"

                            style="
                            height:42px;
                            width:100%;
                            border:1px solid #d1d5db;
                            border-radius:10px 0 0 10px;
                            padding:0 12px;
                        "

                        >



                        <div style="
                        width:45px;
                        height:42px;
                        display:flex;
                        align-items:center;
                        justify-content:center;

                        border:1px solid #d1d5db;

                        border-left:none;

                        border-radius:0 10px 10px 0;
                    ">

                            ₽

                        </div>


                    </div>





                    <div style="
                    margin-top:14px;
                    font-size:14px;
                ">


                        Доступно для списания:


                        <span style="
                        color:#2563eb;
                        font-weight:700;
                    ">
                        500 Б
                    </span>


                    </div>





                    <button style="
                    margin-top:16px;

                    height:42px;

                    padding:0 24px;

                    border:none;

                    border-radius:10px;

                    background:#22c55e;

                    color:white;

                    font-weight:600;
                ">

                        ✓ Списать

                    </button>




                </div>




            </div>



        </div>



    </div>


</x-filament-panels::page>
