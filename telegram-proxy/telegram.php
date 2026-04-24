<?php

/**
 * Telegram API Proxy
 *
 * Принимает POST-запрос с параметрами token, chat_id, text
 * и пересылает сообщение через Telegram Bot API.
 *
 * Размещается на зарубежном сервере, где API Telegram не заблокирован.
 */

header('Content-Type: application/json; charset=utf-8');

// Только POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

// Читаем JSON body
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    // Fallback на form-data / x-www-form-urlencoded
    $input = $_POST;
}

$token   = $input['token']   ?? null;
$chatId  = $input['chat_id'] ?? null;
$text    = $input['text']    ?? null;

// Валидация
if (!$token || !$chatId || !$text) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing required fields: token, chat_id, text']);
    exit;
}

// Опциональные параметры
$parseMode   = $input['parse_mode']   ?? null;
$replyMarkup = $input['reply_markup'] ?? null;

// Формируем запрос к Telegram API
$url = "https://api.telegram.org/bot{$token}/sendMessage";

$payload = [
    'chat_id' => $chatId,
    'text'    => $text,
];

if ($parseMode) {
    $payload['parse_mode'] = $parseMode;
}

if ($replyMarkup) {
    $payload['reply_markup'] = is_string($replyMarkup) ? $replyMarkup : json_encode($replyMarkup);
}

// Отправляем через cURL
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_CONNECTTIMEOUT => 5,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error    = curl_error($ch);
curl_close($ch);

if ($error) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Telegram API error: ' . $error]);
    exit;
}

http_response_code($httpCode);
echo $response;
