/**
 * Prerender Server
 *
 * Рендерит SPA-страницы в готовый HTML для поисковых ботов.
 * Запускает headless Chromium, открывает страницу, ждёт рендер,
 * отдаёт HTML.
 *
 * Запуск: node server.js
 * Порт: 3000 (по умолчанию, можно переопределить через PORT)
 */

const prerender = require('prerender');

const server = prerender({
    port: process.env.PORT || 3000,
    chromeLocation: '/root/.cache/puppeteer/chrome/linux-148.0.7778.97/chrome-linux64/chrome',

    // Ждём до 15 секунд пока React отрендерит страницу
    pageLoadTimeout: 15000,

    // Время ожидания завершения сетевых запросов
    waitAfterLastRequest: 500,

    // Chromium-флаги для серверной среды
    chromeFlags: [
        '--no-sandbox',
        '--headless',
        '--disable-gpu',
        '--disable-dev-shm-usage',
        '--disable-setuid-sandbox',
        '--disable-web-security',
        '--disable-features=IsolateOrigins,site-per-process',
    ],
});

// Плагин: удаляем скрипты из отдаваемого HTML (ботам они не нужны)
server.use(prerender.removeScriptTags());

// Плагин: отдаём HTTP-статус из meta-тега (для 404 и т.д.)
server.use(prerender.httpHeaders());

server.start();

console.log(`Prerender server started on port ${process.env.PORT || 3000}`);
