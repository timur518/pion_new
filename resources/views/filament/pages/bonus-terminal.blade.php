<x-filament-panels::page>


    <div style="
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));
    gap:24px;
">



        {{-- =========================
             ПОИСК КЛИЕНТА
        ========================= --}}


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



                <label style="
    display:block;
    font-size:14px;
    font-weight:600;
    margin-bottom:10px;
">

                    Поиск по номеру телефона

                </label>




                <input

                    type="text"

                    placeholder="+7 (___) ___-__-__"

                    style="
    width:100%;
    height:42px;
    padding:0 14px;

    border-radius:10px;

    border:1px solid #d1d5db;

    font-size:14px;
"

                />





                <div style="
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    margin-top:16px;
">





                    {{-- Найти --}}

                    <button style="
    height:42px;

    padding:0 22px;

    border-radius:10px;

    border:none;

    background:#fbbf24;

    font-weight:600;

    cursor:pointer;

">

                        Найти

                    </button>






                    {{-- QR --}}

                    <button style="
    height:42px;

    padding:0 18px;

    display:flex;

    align-items:center;

    justify-content:center;

    gap:10px;

    border-radius:10px;

    border:1px solid #d1d5db;

    background:white;

    font-weight:600;

    cursor:pointer;

">



<span>
Сканировать QR
</span>




                        <svg

                            width="20"

                            height="20"

                            viewBox="0 0 24 24"

                            fill="none"

                            stroke="currentColor"

                            stroke-width="2"

                            stroke-linecap="round"

                            stroke-linejoin="round"

                        >


                            <rect x="3" y="3" width="7" height="7" rx="1"/>

                            <rect x="14" y="3" width="7" height="7" rx="1"/>

                            <rect x="3" y="14" width="7" height="7" rx="1"/>

                            <path d="M14 14h3v3h-3z"/>

                            <path d="M21 14v7h-7"/>


                        </svg>



                    </button>






                </div>



            </div>


        </div>










        {{-- =========================
             БАЛЛЫ КЛИЕНТА
        ========================= --}}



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

    gap:20px;

    flex-wrap:wrap;


    background:#eff6ff;

    border:1px solid #bfdbfe;

    border-radius:12px;

    padding:16px;

">





                    <div>

                        <div style="
    color:#6b7280;

    font-size:14px;
">

                            Бонусы клиента

                        </div>

                        <div style="
    font-weight:700;

    font-size:16px;
">

                            Клиент: Иван Иванов

                        </div>








                    </div>





                    <div style="
    background:white;

    border:1px solid #bfdbfe;

    border-radius:10px;

    padding:8px 16px;

    font-size:22px;

    font-weight:700;

    color:#2563eb;

">

                        500 Б

                    </div>



                </div>









                {{-- Списание --}}



                <div style="

margin-top:24px;

max-width:380px;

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

flex:1;

border:1px solid #d1d5db;

border-radius:10px 0 0 10px;

padding:0 12px;

font-size:14px;

"

                        />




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


                        <b style="

color:#2563eb;

">


                            500 Б


                        </b>


                    </div>








                    <button style="

margin-top:16px;

height:42px;

padding:0 24px;

border-radius:10px;

background:#22c55e;

color:white;

border:none;

font-weight:600;

cursor:pointer;

">


                        ✓ Списать


                    </button>







                </div>






            </div>



        </div>





    </div>



    {{-- MOBILE FIX --}}

    <style>

        @media(max-width:640px){


            h1{
                font-size:24px!important;
            }


            button{

                width:100%;

            }


            input{

                width:100%!important;

            }


        }



    </style>


</x-filament-panels::page>
