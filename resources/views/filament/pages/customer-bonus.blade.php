<x-filament-panels::page>


    <div style="
    display:flex;
    flex-direction:column;
    gap:24px;
">



        {{-- ==========================
            ВЕРХНИЕ БЛОКИ
        ========================== --}}


        <div style="
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(320px,1fr));
    gap:24px;
">



            {{-- Покупатель --}}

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

                        Покупатель

                    </h2>


                </div>




                <div style="
    padding:24px;
    display:flex;
    flex-direction:column;
    gap:12px;
">



                    <div>

                        <b>Имя:</b>

                        Иванов Иван

                    </div>


                    <div>

                        <b>Телефон:</b>

                        +7(927)443-34-99

                    </div>



                    <div>

                        <b>Email:</b>

                        info@site.ru

                    </div>




                    <div>

                        <b>Город:</b>

                        Казань

                    </div>



                </div>



            </div>







            {{-- Сводка --}}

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

                        Сводка

                    </h2>


                </div>





                <div style="
    padding:24px;
    display:grid;
    gap:18px;
">





                    <div style="
    display:flex;
    justify-content:space-between;
">

<span>
Баланс баллов:
</span>

                        <b style="
    color:#2563eb;
">

                            555 Б

                        </b>


                    </div>




                    <div style="
    display:flex;
    justify-content:space-between;
">

<span>
Списано баллов:
</span>


                        <b>
                            1200 Б
                        </b>


                    </div>





                    <div style="
    display:flex;
    justify-content:space-between;
">

<span>
Количество продаж:
</span>


                        <b>
                            6
                        </b>


                    </div>




                </div>



            </div>



        </div>









        {{-- ==========================
             ИСТОРИЯ БАЛЛОВ
        ========================== --}}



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

                    История баллов

                </h2>


            </div>





            <div style="
    overflow-x:auto;
">



                <table style="
    width:100%;
    border-collapse:collapse;
">



                    <thead>

                    <tr style="
    background:#f9fafb;
">



                        <th style="
    padding:14px;
    text-align:left;
    font-size:14px;
">

                            ID

                        </th>



                        <th style="
    padding:14px;
    text-align:left;
">

                            Дата

                        </th>



                        <th style="
    padding:14px;
    text-align:left;
">

                            Операция

                        </th>



                        <th style="
    padding:14px;
    text-align:left;
">

                            За что

                        </th>



                        <th style="
    padding:14px;
    text-align:left;
">

                            Кол-во баллов

                        </th>



                    </tr>

                    </thead>





                    <tbody>



                    <tr style="
    border-top:1px solid #e5e7eb;
">


                        <td style="padding:14px;">
                            1
                        </td>


                        <td style="padding:14px;">
                            24.06.2026 12:40
                        </td>


                        <td style="padding:14px;color:#16a34a;font-weight:600;">
                            Начисление
                        </td>


                        <td style="padding:14px;">
                            Заказ №4521
                        </td>


                        <td style="padding:14px;font-weight:700;">
                            +300 Б
                        </td>


                    </tr>





                    <tr style="
    border-top:1px solid #e5e7eb;
">


                        <td style="padding:14px;">
                            2
                        </td>


                        <td style="padding:14px;">
                            22.06.2026 15:20
                        </td>


                        <td style="padding:14px;color:#dc2626;font-weight:600;">
                            Списание
                        </td>


                        <td style="padding:14px;">
                            Оффлайн продажа
                        </td>


                        <td style="padding:14px;font-weight:700;">
                            -150 Б
                        </td>


                    </tr>





                    </tbody>



                </table>



            </div>


        </div>









        {{-- ==========================
             УПРАВЛЕНИЕ БАЛАНСОМ
        ========================== --}}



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

                    Управление балансом

                </h2>


            </div>






            <div style="
    padding:24px;

    display:grid;

    grid-template-columns:repeat(auto-fit,minmax(320px,1fr));

    gap:24px;
">







                {{-- Начисление --}}


                <div style="
    padding:20px;

    background:#f0fdf4;

    border:1px solid #bbf7d0;

    border-radius:14px;
">



                    <h3 style="
    margin-top:0;
">

                        Начислить баллы

                    </h3>




                    <input

                        placeholder="Количество баллов"

                        style="
width:100%;
height:42px;
border-radius:10px;
border:1px solid #d1d5db;
padding:0 12px;
margin-bottom:12px;
"

                    />



                    <input

                        placeholder="Основание"

                        style="
width:100%;
height:42px;
border-radius:10px;
border:1px solid #d1d5db;
padding:0 12px;
margin-bottom:16px;
"

                    />




                    <button style="
height:42px;
padding:0 24px;
background:#22c55e;
border:none;
border-radius:10px;
color:white;
font-weight:600;
">

                        Начислить

                    </button>



                </div>








                {{-- Списание --}}


                <div style="
    padding:20px;

    background:#fef2f2;

    border:1px solid #fecaca;

    border-radius:14px;
">



                    <h3 style="
    margin-top:0;
">

                        Списать баллы

                    </h3>




                    <input

                        placeholder="Количество баллов"

                        style="
width:100%;
height:42px;
border-radius:10px;
border:1px solid #d1d5db;
padding:0 12px;
margin-bottom:12px;
"

                    />



                    <input

                        placeholder="Основание"

                        style="
width:100%;
height:42px;
border-radius:10px;
border:1px solid #d1d5db;
padding:0 12px;
margin-bottom:16px;
"

                    />




                    <button style="
height:42px;
padding:0 24px;
background:#ef4444;
border:none;
border-radius:10px;
color:white;
font-weight:600;
">

                        Списать

                    </button>



                </div>







            </div>



        </div>








    </div>





    <style>

        @media(max-width:640px){


            table{
                font-size:13px;
            }


            h2{
                font-size:18px!important;
            }


        }


    </style>



</x-filament-panels::page>
