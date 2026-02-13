<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- SEO: Title и Description из настроек --}}
    <title>{{ $settings->home_title ?? config('app.name', 'Laravel') }}</title>
    @if($settings && $settings->home_description)
        <meta name="description" content="{{ $settings->home_description }}">
    @endif

    {{-- Favicon из настроек --}}
    @if($settings && $settings->favicon_path)
        <link rel="icon" type="image/x-icon" href="{{ url(Storage::disk('public')->url($settings->favicon_path)) }}">
    @endif

    {{-- Google Fonts - Montserrat --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Яндекс Метрика из настроек --}}
    @if($settings && $settings->yandex_metrika_code)
        {!! $settings->yandex_metrika_code !!}
    @endif

    {{-- Прочие скрипты в head из настроек --}}
    @if($settings && $settings->custom_head_scripts)
        {!! $settings->custom_head_scripts !!}
    @endif

    {{-- ВАЖНО: преамбула для React Fast Refresh --}}
    {{-- @viteReactRefresh --}}

    {{-- Подключаем наш entry --}}
    {{-- @vite('resources/react/main.tsx') --}}

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .message-container {
            text-align: center;
            color: white;
            padding: 40px;
            animation: fadeIn 1.5s ease-in;
        }
        .message-container h1 {
            font-size: 3rem;
            font-weight: 700;
            margin: 0 0 20px 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        .message-container p {
            font-size: 1.5rem;
            font-weight: 400;
            opacity: 0.9;
        }
        .flower-icon {
            font-size: 5rem;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
    </style>
</head>
<body>
    <div class="message-container">
        <div class="flower-icon">🌸</div>
        <h1>Скоро здесь появится что-то прекрасное!</h1>
        <p>Мы работаем над чем-то особенным для вас</p>
    </div>
    {{-- <div id="root"></div> --}}
</body>
</html>

