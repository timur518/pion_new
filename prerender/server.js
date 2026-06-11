/**
 * Prerender Server
 *
 * Рендерит SPA-страницы в готовый HTML для поисковых ботов.
 * Использует puppeteer для управления headless Chrome.
 *
 * Запуск: node server.js
 * Порт: 3000 (по умолчанию, можно переопределить через PORT)
 */

const http = require('http');
const puppeteer = require('puppeteer');

const PORT = process.env.PORT || 3000;

let browser = null;

async function startBrowser() {
    browser = await puppeteer.launch({
        headless: 'new',
        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-gpu',
            '--disable-dev-shm-usage',
            '--disable-web-security',
            '--disable-features=IsolateOrigins,site-per-process',
        ],
    });
    console.log('Chrome started successfully');
}

async function renderPage(url) {
    const page = await browser.newPage();

    try {
        // Блокируем ненужные ресурсы для скорости
        await page.setRequestInterception(true);
        page.on('request', (req) => {
            const type = req.resourceType();
            if (['image', 'font', 'media'].includes(type)) {
                req.abort();
            } else {
                req.continue();
            }
        });

        await page.goto(url, {
            waitUntil: 'networkidle0',
            timeout: 15000,
        });

        // Ждём пока React отрендерит контент
        await page.waitForFunction(
            () => {
                const root = document.getElementById('root');
                return root && root.children.length > 0;
            },
            { timeout: 10000 }
        );

        const html = await page.content();

        // Удаляем script-теги (ботам не нужны)
        const cleanHtml = html.replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '');

        return cleanHtml;
    } finally {
        await page.close();
    }
}

const server = http.createServer(async (req, res) => {
    // GET /render?url=https://example.com/page
    const parsedUrl = new URL(req.url, `http://localhost:${PORT}`);

    if (parsedUrl.pathname !== '/render') {
        res.writeHead(400, { 'Content-Type': 'text/plain' });
        res.end('Use /render?url=<encoded_url>');
        return;
    }

    const targetUrl = parsedUrl.searchParams.get('url');
    if (!targetUrl) {
        res.writeHead(400, { 'Content-Type': 'text/plain' });
        res.end('Missing url parameter');
        return;
    }

    console.log(`Rendering: ${targetUrl}`);

    try {
        const html = await renderPage(targetUrl);
        res.writeHead(200, {
            'Content-Type': 'text/html; charset=utf-8',
            'X-Prerender': 'true',
        });
        res.end(html);
        console.log(`Done: ${targetUrl}`);
    } catch (err) {
        console.error(`Error rendering ${targetUrl}:`, err.message);
        res.writeHead(500, { 'Content-Type': 'text/plain' });
        res.end('Render error');
    }
});

(async () => {
    await startBrowser();
    server.listen(PORT, () => {
        console.log(`Prerender server listening on port ${PORT}`);
    });
})();
