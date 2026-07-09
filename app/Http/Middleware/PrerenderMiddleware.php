<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Support\Logger\SiteLogger;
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

    /**
     * Параметры URL, которые не влияют на контент страницы (UTM, рекламные метки).
     * Исключаются из ключа кэша, чтобы один и тот же URL с разными метками
     * использовал единый кэш.
     */
    private const IGNORED_QUERY_PARAMS = [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
        'yclid', 'gclid', 'fbclid', 'ysclid', 'from',
    ];

    /**
     * TTL кэша пререндера — 24 часа.
     */
    private const CACHE_TTL_SECONDS = 86400;

    private function getPrerenderedResponse(Request $request): ?Response
    {
        $cacheKey = $this->buildCacheKey($request);

        // Проверяем кэш
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return response($cached, 200)
                ->header('Content-Type', 'text/html')
                ->header('X-Prerender', 'cached');
        }

        // Рендерим
        $prerenderUrl = config('prerender.server_url', 'http://localhost:3000');
        $siteUrl = config('prerender.site_url', config('app.url'));

        $pageUrl = $siteUrl . $request->getRequestUri();
        $renderUrl = rtrim($prerenderUrl, '/') . '/render?url=' . urlencode($pageUrl);

        try {
            $response = Http::timeout(20)->get($renderUrl);

            if ($response->successful()) {
                $html = $response->body();

                // Сохраняем в кэш на 24 часа
                Cache::put($cacheKey, $html, self::CACHE_TTL_SECONDS);

                return response($html, $response->status())
                    ->header('Content-Type', 'text/html')
                    ->header('X-Prerender', 'true');
            }
        } catch (\Exception $e) {
//            SiteLogger::warning('Prerender: сервер не ответил, отдаём SPA', [
//                'url' => $renderUrl,
//                'error' => class_basename($e) . ': ' . $e->getMessage(),
//            ]);
        }

        return null;
    }

    /**
     * Формирует ключ кэша из URL, исключая UTM и рекламные параметры.
     */
    private function buildCacheKey(Request $request): string
    {
        $path = $request->getPathInfo();

        // Берём только значимые query-параметры (city, category и т.д.)
        $params = $request->query();
        foreach (self::IGNORED_QUERY_PARAMS as $param) {
            unset($params[$param]);
        }

        ksort($params);
        $query = !empty($params) ? '?' . http_build_query($params) : '';

        return 'prerender:' . md5($path . $query);
    }
}
