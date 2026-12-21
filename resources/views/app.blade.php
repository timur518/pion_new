<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

    {{-- SEO: Title и Description из настроек --}}
    <title>{{ $settings->home_title ?? config('app.name', 'Laravel') }}</title>
    @if($settings && $settings->home_description)
        <meta name="description" content="{{ $settings->home_description }}">
    @endif

    {{-- Favicon из настроек --}}
    @if($settings && $settings->favicon_path)
        <link rel="icon" type="image/x-icon" href="{{ url(Storage::disk('public')->url($settings->favicon_path)) }}">
    @endif

    {{-- Аналитические счётчики (Яндекс Метрика, Top.Mail.Ru и др.) --}}
    {{-- Передаём через глобальную переменную, запуск откладывается до согласия пользователя --}}
    <script>
        window.__ANALYTICS_SCRIPTS__ = {
            yandex_metrika_code: @json($settings->yandex_metrika_code ?? null)
        };
    </script>

    {{-- Прочие скрипты в head из настроек (загружаются сразу) --}}
    @if($settings && $settings->custom_head_scripts)
        {!! $settings->custom_head_scripts !!}
    @endif

    @include('shared.brand-colors')

    {{-- ВАЖНО: преамбула для React Fast Refresh --}}
     @viteReactRefresh

    {{-- Подключаем наш entry --}}
     @vite('resources/react/main.tsx')
</head>
<body>
<div id="root"></div>
</body>
</html>

