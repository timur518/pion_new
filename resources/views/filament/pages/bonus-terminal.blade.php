<x-filament-panels::page>

    <div style="
    width:100%;
    display:flex;
    flex-direction:column;
    gap:32px;
">


        {{-- Заголовок --}}
        <div>

            <h1 style="
            margin:0;
            font-size:42px;
            font-weight:800;
            color:#111827;
            letter-spacing:-1px;
        ">
                Баллы клиента
            </h1>

        </div>




        {{-- Поиск --}}
        <div style="
        background:#ffffff;
        border:1px solid #e5e7eb;
        border-radius:28px;
        box-shadow:0 10px 30px rgba(0,0,0,0.04);
        overflow:hidden;
    ">


            <div style="
            padding:32px;
            border-bottom:1px solid #e5e7eb;
        ">

                <h2 style="
                margin:0;
                font-size:28px;
                font-weight:700;
                color:#111827;
            ">
                    Поиск клиента
                </h2>

            </div>




            <div style="
            padding:32px;
        ">


                <div style="
                font-size:20px;
                font-weight:500;
                margin-bottom:16px;
                color:#111827;
            ">
                    Поиск по номеру телефона
                </div>




                <input

                    type="text"

                    placeholder="+7 (___) ___-__-__"

                    style="
                    width:500px;
                    height:58px;
                    padding:0 20px;
                    border-radius:14px;
                    border:1px solid #d1d5db;
                    font-size:20px;
                    outline:none;
                "

                >





                <div style="
                display:flex;
                gap:16px;
                margin-top:24px;
            ">



                    <button style="
                    height:58px;
                    padding:0 34px;
                    border:none;
                    border-radius:14px;
                    background:#ffb800;
                    color:#111827;
                    font-size:20px;
                    font-weight:700;
                    cursor:pointer;
                ">

                        🔍
                        Найти

                    </button>





                    <button style="
                    height:58px;
                    padding:0 34px;
                    border-radius:14px;
                    border:1px solid #d1d5db;
                    background:white;
                    color:#111827;
                    font-size:20px;
                    font-weight:600;
                    cursor:pointer;
                ">

                        ▦
                        Сканировать QR

                    </button>



                </div>



            </div>


        </div>







        {{-- Клиент --}}
        <div style="
        background:white;
        border:1px solid #e5e7eb;
        border-radius:28px;
        box-shadow:0 10px 30px rgba(0,0,0,0.04);
        overflow:hidden;
    ">



            <div style="
            padding:32px;
            border-bottom:1px solid #e5e7eb;
        ">


                <h2 style="
                margin:0;
                font-size:28px;
                font-weight:700;
            ">

                    Баллы клиента

                </h2>


            </div>





            <div style="
            padding:32px;
            display:flex;
            flex-direction:column;
            gap:32px;
        ">




                {{-- Информация клиента --}}

                <div style="
                display:flex;
                justify-content:space-between;
                align-items:center;

                background:#eff6ff;

                border:1px solid #bfdbfe;

                border-radius:18px;

                padding:24px;
            ">




                    <div style="
                    display:flex;
                    align-items:center;
                    gap:20px;
                ">


                        <div style="
                        width:64px;
                        height:64px;

                        border-radius:50%;

                        background:#dbeafe;

                        display:flex;

                        align-items:center;

                        justify-content:center;

                        font-size:32px;
                    ">

                            👤

                        </div>





                        <div>


                            <div style="
                            font-size:22px;
                            font-weight:700;
                        ">

                                Клиент: Иван Иванов

                            </div>



                            <div style="
                            margin-top:6px;
                            color:#6b7280;
                            font-size:18px;
                        ">

                                Бонусы клиента

                            </div>


                        </div>



                    </div>





                    <div style="
                    background:white;

                    border:1px solid #bfdbfe;

                    border-radius:14px;

                    padding:12px 28px;

                    font-size:34px;

                    font-weight:800;

                    color:#2563eb;
                ">


                        500 Б


                    </div>



                </div>







                {{-- Списание --}}

                <div style="
                width:520px;
                display:flex;
                flex-direction:column;
                gap:18px;
            ">



                    <div style="
                    font-size:20px;
                    font-weight:700;
                ">

                        Введите сумму покупки

                    </div>





                    <div style="
                    display:flex;
                ">


                        <input

                            value="5500"

                            style="
                            flex:1;
                            height:58px;
                            border:1px solid #d1d5db;
                            border-radius:14px 0 0 14px;
                            padding:0 20px;
                            font-size:20px;
                        "

                        >



                        <div style="
                        width:70px;
                        height:58px;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        border:1px solid #d1d5db;
                        border-left:none;
                        border-radius:0 14px 14px 0;
                        font-size:22px;
                    ">

                            ₽

                        </div>


                    </div>





                    <div style="
                    font-size:20px;
                    color:#374151;
                ">


                        Доступно для списания:


                        <span style="
                        color:#2563eb;
                        font-weight:800;
                    ">
                        500 Б
                    </span>


                    </div>





                    <button style="
                    width:220px;
                    height:60px;

                    background:#22c55e;

                    color:white;

                    border:none;

                    border-radius:14px;

                    font-size:22px;

                    font-weight:700;

                    cursor:pointer;
                ">


                        ✓

                        Списать


                    </button>



                </div>



            </div>



        </div>



    </div>


</x-filament-panels::page>
