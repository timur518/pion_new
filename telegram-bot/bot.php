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

// SQLite для истории переписки
$dbPath = __DIR__ . '/chat_history.sqlite';
$db = new PDO("sqlite:$dbPath");
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("
    CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        chat_id INTEGER NOT NULL,
        role TEXT NOT NULL,
        content TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");
$db->exec("CREATE INDEX IF NOT EXISTS idx_chat_id ON messages(chat_id)");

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
                    "• Настройкам магазинов и доставки\n" .
                    "• Настройкам оплаты (YooKassa)\n" .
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
                clearHistory($db, $chatId);
                sendTelegram($http, $config['telegram_token'], $chatId,
                    "🧹 История переписки очищена. Можете задавать новые вопросы!",
                    $update['message']['message_id']
                );
                continue;
            }

            $replyToMessageId = $update['message']['message_id'];

            // Сохраняем сообщение пользователя
            saveMessage($db, $chatId, 'user', $text);

            // Получаем историю
            $history = getHistory($db, $chatId, $config['max_history']);

            // Отправляем "печатает..."
            sendChatAction($http, $config['telegram_token'], $chatId);

            // Запрос к OpenAI
            $reply = askOpenAI($http, $config, $systemPrompt, $history);

            // Сохраняем ответ
            saveMessage($db, $chatId, 'assistant', $reply);

            // Отправляем в Telegram (в группе — ответом на сообщение)
            sendTelegram($http, $config['telegram_token'], $chatId, $reply, $replyToMessageId);

            echo "🤖 [{$chatId}]: " . mb_substr($reply, 0, 100) . "...\n";
        }

    } catch (\GuzzleHttp\Exception\ConnectException $e) {
        echo "⚠️ Ошибка соединения: " . $e->getMessage() . "\n";
        sleep(5);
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
        'parse_mode' => 'Markdown',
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
                'model'       => $config['openai_model'],
                'messages'    => $messages,
                'max_tokens'  => 2000,
                'temperature' => 0.7,
            ],
        ]);

        $data = json_decode($response->getBody(), true);
        return $data['choices'][0]['message']['content'] ?? 'Не удалось получить ответ от AI.';

    } catch (\Exception $e) {
        echo "❌ OpenAI ошибка: " . $e->getMessage() . "\n";
        return '⚠️ Произошла ошибка при обращении к AI. Попробуйте ещё раз через несколько секунд.';
    }
}

function saveMessage(PDO $db, int $chatId, string $role, string $content): void
{
    $stmt = $db->prepare("INSERT INTO messages (chat_id, role, content) VALUES (?, ?, ?)");
    $stmt->execute([$chatId, $role, $content]);
}

function getHistory(PDO $db, int $chatId, int $limit): array
{
    $stmt = $db->prepare("
        SELECT role, content FROM messages
        WHERE chat_id = ?
        ORDER BY id DESC
        LIMIT ?
    ");
    $stmt->execute([$chatId, $limit]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return array_reverse($rows); // Возвращаем в хронологическом порядке
}

function clearHistory(PDO $db, int $chatId): void
{
    $stmt = $db->prepare("DELETE FROM messages WHERE chat_id = ?");
    $stmt->execute([$chatId]);
}

