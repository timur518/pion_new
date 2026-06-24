<x-filament-panels::page>


    <style>

        .customer-page {

            font-size:14px;

            color:#111827;

        }


        .customer-page h2 {

            margin:0;

            font-size:16px !important;

            font-weight:700;

            line-height:24px;

        }


        .customer-page h3 {

            margin-top:0;

            font-size:15px !important;

            font-weight:600;

        }



        .customer-page input {

            font-size:14px;

        }



        .customer-page button {

            font-size:14px;

        }



        .customer-page table {

            font-size:13px;

        }



        .customer-page b {

            font-weight:600;

        }


    </style>




    <div
        class="customer-page"

        style="
    display:flex;
    flex-direction:column;
    gap:20px;
">






        {{-- ==========================
             ВЕРХНИЕ КАРТОЧКИ
        ========================== --}}



        <div style="
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(320px,1fr));
    gap:20px;
">





            {{-- Покупатель --}}


            <div style="
    background:white;
    border:1px solid #e5e7eb;
    border-radius:14px;
    overflow:hidden;
">



                <div style="
    padding:16px 20px;
    border-bottom:1px solid #e5e7eb;
">

                    <h2>

                        Покупатель

                    </h2>

                </div>





                <div style="
    padding:20px;
    display:flex;
    flex-direction:column;
    gap:10px;
">



                    <div>

                        <b>Имя:</b>

                        {{ $customer['name'] }}

                    </div>



                    <div>

                        <b>Телефон:</b>

                        {{ $customer['phone'] }}

                    </div>



                    <div>

                        <b>Email:</b>

                        {{ $customer['email'] }}

                    </div>



                    <div>

                        <b>Город:</b>

                        {{ $customer['city'] }}

                    </div>



                </div>


            </div>









            {{-- Сводка --}}



            <div style="
    background:white;
    border:1px solid #e5e7eb;
    border-radius:14px;
    overflow:hidden;
">



                <div style="
    padding:16px 20px;
    border-bottom:1px solid #e5e7eb;
">


                    <h2>

                        Сводка

                    </h2>


                </div>





                <div style="
    padding:20px;
    display:flex;
    flex-direction:column;
    gap:14px;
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

                            {{ $summary['balance'] }} Б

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

                            {{ $summary['spent'] }} Б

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

                            {{ $summary['orders'] }}

                        </b>


                    </div>





                </div>


            </div>





        </div>









        {{-- ==========================
             ИСТОРИЯ
        ========================== --}}



        <div style="
    background:white;
    border:1px solid #e5e7eb;
    border-radius:14px;
    overflow:hidden;
">



            <div style="
    padding:16px 20px;
    border-bottom:1px solid #e5e7eb;
">


                <h2>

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
    padding:12px 16px;
    text-align:left;
">

                            ID

                        </th>


                        <th style="
    padding:12px 16px;
    text-align:left;
">

                            Дата

                        </th>


                        <th style="
    padding:12px 16px;
    text-align:left;
">

                            Операция

                        </th>


                        <th style="
    padding:12px 16px;
    text-align:left;
">

                            За что

                        </th>

                        <th style="
    padding:12px 16px;
    text-align:left;
">

                            Локация

                        </th>

                        <th style="
    padding:12px 16px;
    text-align:left;
">

                            Баллы

                        </th>


                    </tr>


                    </thead>





                    <tbody>



                    @foreach($history as $item)



                        <tr style="
    border-top:1px solid #e5e7eb;
">



                            <td style="
    padding:12px 16px;
">

                                {{ $item['id'] }}

                            </td>



                            <td style="
    padding:12px 16px;
">

                                {{ $item['date'] }}

                            </td>




                            <td style="
    padding:12px 16px;

    @if($item['type'] === 'Начисление')
        color:#16a34a;
    @else
        color:#dc2626;
    @endif

    font-weight:600;
">

                                {{ $item['type'] }}

                            </td>




                            <td style="
    padding:12px 16px;
">

                                {{ $item['reason'] }}

                            </td>




                            <td style="
    padding:12px 16px;
    font-weight:600;
">

                                {{ $item['amount'] }}

                            </td>

                            <td style="
    padding:12px 16px;
">

                                {{ $item['location'] }}

                            </td>




                        </tr>



                    @endforeach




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
    border-radius:14px;
    overflow:hidden;
">



            <div style="
    padding:16px 20px;
    border-bottom:1px solid #e5e7eb;
">


                <h2>

                    Управление балансом

                </h2>


            </div>







            <div style="
    padding:20px;

    display:grid;

    grid-template-columns:repeat(auto-fit,minmax(300px,1fr));

    gap:20px;
">






                {{-- Начислить --}}


                <div style="
    padding:16px;

    background:#f0fdf4;

    border:1px solid #bbf7d0;

    border-radius:12px;
">



                    <h3>

                        Начислить баллы

                    </h3>




                    <input

                        placeholder="Количество баллов"

                        style="
    width:100%;
    height:40px;

    border:1px solid #d1d5db;

    border-radius:8px;

    padding:0 12px;

    margin-bottom:10px;
"

                    />



                    <input

                        placeholder="Основание"

                        style="
    width:100%;
    height:40px;

    border:1px solid #d1d5db;

    border-radius:8px;

    padding:0 12px;

    margin-bottom:12px;
"

                    />





                    <button style="
    height:40px;

    padding:0 20px;

    background:#22c55e;

    color:white;

    border:none;

    border-radius:8px;

    font-weight:600;
">

                        Начислить

                    </button>



                </div>









                {{-- Списать --}}



                <div style="
    padding:16px;

    background:#fef2f2;

    border:1px solid #fecaca;

    border-radius:12px;
">



                    <h3>

                        Списать баллы

                    </h3>




                    <input

                        placeholder="Количество баллов"

                        style="
    width:100%;
    height:40px;

    border:1px solid #d1d5db;

    border-radius:8px;

    padding:0 12px;

    margin-bottom:10px;
"

                    />



                    <input

                        placeholder="Основание"

                        style="
    width:100%;
    height:40px;

    border:1px solid #d1d5db;

    border-radius:8px;

    padding:0 12px;

    margin-bottom:12px;
"

                    />





                    <button style="
    height:40px;

    padding:0 20px;

    background:#ef4444;

    color:white;

    border:none;

    border-radius:8px;

    font-weight:600;
">

                        Списать

                    </button>



                </div>






            </div>



        </div>







    </div>



</x-filament-panels::page>
