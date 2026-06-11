<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware для пререндеринга SPA-страниц для поисковых ботов.
 *
 * Определяет бота по User-Agent, делает запрос к локальному
 * prerender-серверу и отдаёт готовый HTML вместо SPA-шаблона.
 */
class PrerenderMiddleware
{
    /**
     * User-Agent паттерны поисковых ботов и AI-краулеров.
     */
    private const BOT_AGENTS = [
        'yandex',
        'googlebot',
        'bingbot',
        'slurp',          // Yahoo
        'duckduckbot',
        'baiduspider',
        'sogou',
        'facebot',        // Facebook
        'ia_archiver',    // Alexa
        'twitterbot',
        'linkedinbot',
        'whatsapp',
        'telegrambot',
        'applebot',
        'semrushbot',
        'ahrefsbot',
        'mj12bot',
        'dotbot',
        'petalbot',
        'gptbot',         // OpenAI
        'chatgpt',
        'claudebot',      // Anthropic
        'claude-web',
        'bytespider',     // TikTok
        'yandexrenderresourcesbot',
    ];

    /**
     * Расширения файлов, которые не нужно пререндерить.
     */
    private const IGNORED_EXTENSIONS = [
        '.js', '.css', '.xml', '.json', '.ico', '.txt',
        '.png', '.jpg', '.jpeg', '.gif', '.webp', '.svg',
        '.woff', '.woff2', '.ttf', '.eot',
        '.map', '.mp4', '.webm', '.pdf',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // Пререндеринг отключен — пропускаем
        if (!config('prerender.enabled', false)) {
            return $next($request);
        }

        // Только GET-запросы
        if (!$request->isMethod('GET')) {
            return $next($request);
        }

        // Пропускаем запросы к файлам (статика)
        $path = $request->getPathInfo();
        foreach (self::IGNORED_EXTENSIONS as $ext) {
            if (str_ends_with(strtolower($path), $ext)) {
                return $next($request);
            }
        }

        // Пропускаем admin и api маршруты
        if (str_starts_with($path, '/admin') || str_starts_with($path, '/api')) {
            return $next($request);
        }

        // Проверяем, бот ли это
        if (!$this->isBot($request)) {
            return $next($request);
        }

        // Запрашиваем отрендеренную страницу у prerender-сервера
        return $this->getPrerenderedResponse($request) ?? $next($request);
    }

    private function isBot(Request $request): bool
    {
        $userAgent = strtolower($request->userAgent() ?? '');

        foreach (self::BOT_AGENTS as $bot) {
            if (str_contains($userAgent, $bot)) {
                return true;
            }
        }

        return false;
    }

    private function getPrerenderedResponse(Request $request): ?Response
    {
        $prerenderUrl = config('prerender.server_url', 'http://localhost:3000');
        $siteUrl = config('prerender.site_url', config('app.url'));

        // Собираем полный URL страницы
        $pageUrl = $siteUrl . $request->getRequestUri();
        $renderUrl = rtrim($prerenderUrl, '/') . '/render?url=' . urlencode($pageUrl);

        try {
            $response = Http::timeout(20)->get($renderUrl);

            if ($response->successful()) {
                return response($response->body(), $response->status())
                    ->header('Content-Type', 'text/html')
                    ->header('X-Prerender', 'true');
            }
        } catch (\Exception $e) {
            // Если prerender-сервер недоступен — отдаём обычный SPA
            report($e);
        }

        return null;
    }
}
