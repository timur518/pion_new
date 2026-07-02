<?php

/**
 * Telegram бот-помощник по управлению сайтом Pionflo.
 *
 * Запуск: php bot.php
 * Работает в режиме long polling (не требует вебхука).
 */

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/knowledge.php';

use GuzzleHttp\Client;

// Загружаем .env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();
$dotenv->required(['TELEGRAM_BOT_TOKEN', 'OPENAI_API_KEY']);

// Конфигурация
$config = [
    'telegram_token' => $_ENV['TELEGRAM_BOT_TOKEN'],
    'openai_key'     => $_ENV['OPENAI_API_KEY'],
    'openai_model'   => $_ENV['OPENAI_MODEL'] ?? 'gpt-4o-mini',
    'max_history'    => (int) ($_ENV['MAX_HISTORY_MESSAGES'] ?? 20),
    'bot_username'   => $_ENV['TELEGRAM_BOT_USERNAME'] ?? 'ph123tttbot',
];

// HTTP клиент
$http = new Client(['timeout' => 60]);

// JSON-файл для истории переписки
$historyFile = __DIR__ . '/chat_history.json';

// Системный промпт
$systemPrompt = getSystemPrompt();

echo "🤖 Бот запущен! Ожидаю сообщения...\n";

$offset = 0;

while (true) {
    try {
        // Long polling — получаем обновления от Telegram
        $response = $http->get("https://api.telegram.org/bot{$config['telegram_token']}/getUpdates", [
            'query' => [
                'offset'  => $offset,
                'timeout' => 30,
            ],
        ]);

        $data = json_decode($response->getBody(), true);

        if (!$data['ok'] || empty($data['result'])) {
            continue;
        }

        foreach ($data['result'] as $update) {
            $offset = $update['update_id'] + 1;

            // Обрабатываем только текстовые сообщения
            if (!isset($update['message']['text'])) {
                continue;
            }

            $chatId = $update['message']['chat']['id'];
            $text = trim($update['message']['text']);
            $userName = $update['message']['from']['first_name'] ?? 'Пользователь';
            $chatType = $update['message']['chat']['type'] ?? 'private'; // private, group, supergroup

            // В группах реагируем только если бота упомянули (@username) или ответили на его сообщение
            if ($chatType !== 'private') {
                $botMention = '@' . $config['bot_username'];
                $isMentioned = stripos($text, $botMention) !== false;
                $isReplyToBot = isset($update['message']['reply_to_message']['from']['is_bot'])
                    && $update['message']['reply_to_message']['from']['is_bot'] === true
                    && ($update['message']['reply_to_message']['from']['username'] ?? '') === $config['bot_username'];

                if (!$isMentioned && !$isReplyToBot) {
                    continue; // Игнорируем сообщение — бот не упомянут
                }

                // Убираем @username из текста, чтобы не засорять запрос к AI
                $text = trim(str_ireplace($botMention, '', $text));

                if (empty($text)) {
                    sendTelegram($http, $config['telegram_token'], $chatId,
                        "Задайте вопрос после упоминания, например:\n@{$config['bot_username']} как добавить товар?",
                        $update['message']['message_id']
                    );
                    continue;
                }
            }

            echo "📩 [{$chatId}] {$userName}: {$text}\n";

            // Команда /start (только в личке)
            if ($text === '/start' && $chatType === 'private') {
                sendTelegram($http, $config['telegram_token'], $chatId,
                    "👋 Привет, {$userName}!\n\n" .
                    "Я — AI-помощник по управлению сайтом Pionflo.\n\n" .
                    "Задавай мне любые вопросы по:\n" .
                    "• Работе с админ-панелью\n" .
                    "• Добавлению/редактированию товаров\n" .
                    "• Управлению заказами\n" .
                    "• Настройкам магазинов, доставки и платежей\n" .
                    "• Настройкам оплаты (YooKassa / Yandex Pay / Evotor)\n" .
                    "• Промокодам и баннерам\n" .
                    "• Настройкам уведомлений\n" .
                    "• И многому другому!\n\n" .
                    "Для очистки истории переписки: /clear"
                );
                continue;
            }

            // Команда /clear — очистка истории
            $clearCmd = '/clear';
            if ($text === $clearCmd || $text === $clearCmd . '@' . $config['bot_username']) {
                clearHistory($historyFile, $chatId);
                sendTelegram($http, $config['telegram_token'], $chatId,
                    "🧹 История переписки очищена. Можете задавать новые вопросы!",
                    $update['message']['message_id']
                );
                continue;
            }

            $replyToMessageId = $update['message']['message_id'];

            // Сохраняем сообщение пользователя
            saveMessage($historyFile, $chatId, 'user', $text, $config['max_history']);

            // Получаем историю
            $history = getHistory($historyFile, $chatId);

            // Отправляем "печатает..."
            sendChatAction($http, $config['telegram_token'], $chatId);

            // Запрос к OpenAI
            $reply = askOpenAI($http, $config, $systemPrompt, $history);

            // Сохраняем ответ
            saveMessage($historyFile, $chatId, 'assistant', $reply, $config['max_history']);

            // Отправляем в Telegram (в группе — ответом на сообщение)
            sendTelegram($http, $config['telegram_token'], $chatId, $reply, $replyToMessageId);

            echo "🤖 [{$chatId}]: " . mb_substr($reply, 0, 100) . "...\n";
        }

    } catch (\GuzzleHttp\Exception\ConnectException $e) {
        echo "⚠️ Ошибка соединения: " . $e->getMessage() . "\n";
        sleep(5);
    } catch (\GuzzleHttp\Exception\ClientException $e) {
        $code = $e->getResponse()->getStatusCode();
        if ($code === 409) {
            echo "⚠️ Конфликт (409): другой процесс бота ещё активен. Жду 10 сек...\n";
            sleep(10);
        } else {
            echo "❌ Telegram ошибка ({$code}): " . $e->getMessage() . "\n";
            sleep(5);
        }
    } catch (\Exception $e) {
        echo "❌ Ошибка: " . $e->getMessage() . "\n";
        sleep(2);
    }
}

// === Функции ===

function sendTelegram(Client $http, string $token, int $chatId, string $text, ?int $replyToMessageId = null): void
{
    $payload = [
        'chat_id'    => $chatId,
        'text'       => $text,
        'parse_mode' => 'HTML',
    ];
    if ($replyToMessageId) {
        $payload['reply_to_message_id'] = $replyToMessageId;
    }

    try {
        $http->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'json' => $payload,
        ]);
    } catch (\Exception $e) {
        // Если Markdown не парсится — отправляем без форматирования
        unset($payload['parse_mode']);
        try {
            $http->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'json' => $payload,
            ]);
        } catch (\Exception $e2) {
            echo "❌ Не удалось отправить сообщение: " . $e2->getMessage() . "\n";
        }
    }
}

function sendChatAction(Client $http, string $token, int $chatId): void
{
    try {
        $http->post("https://api.telegram.org/bot{$token}/sendChatAction", [
            'json' => [
                'chat_id' => $chatId,
                'action'  => 'typing',
            ],
        ]);
    } catch (\Exception $e) {
        // Не критично
    }
}

function askOpenAI(Client $http, array $config, string $systemPrompt, array $history): string
{
    $messages = [
        ['role' => 'system', 'content' => $systemPrompt],
    ];

    foreach ($history as $msg) {
        $messages[] = [
            'role'    => $msg['role'],
            'content' => $msg['content'],
        ];
    }

    try {
        $response = $http->post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => "Bearer {$config['openai_key']}",
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'model'                  => $config['openai_model'],
                'messages'               => $messages,
                'max_completion_tokens'  => 2000,
                'temperature'            => 0.7,
            ],
        ]);

        $data = json_decode($response->getBody(), true);
        return $data['choices'][0]['message']['content'] ?? 'Не удалось получить ответ от AI.';

    } catch (\Exception $e) {
        echo "❌ OpenAI ошибка: " . $e->getMessage() . "\n";
        return '⚠️ Произошла ошибка при обращении к AI. Попробуйте ещё раз через несколько секунд.';
    }
}

function loadAllHistory(string $file): array
{
    if (!file_exists($file)) {
        return [];
    }
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function saveAllHistory(string $file, array $data): void
{
    file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function saveMessage(string $file, int $chatId, string $role, string $content, int $maxMessages = 20): void
{
    $all = loadAllHistory($file);
    $key = (string) $chatId;
    if (!isset($all[$key])) {
        $all[$key] = [];
    }
    $all[$key][] = ['role' => $role, 'content' => $content];
    // Обрезаем до лимита
    $all[$key] = array_slice($all[$key], -$maxMessages);
    saveAllHistory($file, $all);
}

function getHistory(string $file, int $chatId): array
{
    $all = loadAllHistory($file);
    return $all[(string) $chatId] ?? [];
}

function clearHistory(string $file, int $chatId): void
{
    $all = loadAllHistory($file);
    unset($all[(string) $chatId]);
    saveAllHistory($file, $all);
}
