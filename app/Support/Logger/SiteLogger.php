<?php

namespace App\Support\Logger;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Stringable;
use Throwable;

final class SiteLogger
{
    private const LOG_NAME = 'Site';

    public static function emergency(mixed $message, array $context = []): void
    {
        self::write('emergency', $message, $context);
    }

    public static function alert(mixed $message, array $context = []): void
    {
        self::write('alert', $message, $context);
    }

    public static function critical(mixed $message, array $context = []): void
    {
        self::write('critical', $message, $context);
    }

    public static function error(mixed $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function warning(mixed $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    public static function notice(mixed $message, array $context = []): void
    {
        self::write('notice', $message, $context);
    }

    public static function info(mixed $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function debug(mixed $message, array $context = []): void
    {
        self::write('debug', $message, $context);
    }

    public static function log(string $level, mixed $message, array $context = []): void
    {
        self::write($level, $message, $context);
    }

    private static function write(string $level, mixed $message, array $context): void
    {
        Log::log($level, $message, $context);

        try {
            $activity = activity(self::LOG_NAME)
                ->event(self::formatEvent($level))
                ->withProperties(self::buildProperties($level, $context));

            $causer = auth()->user();

            if ($causer instanceof Model) {
                $activity->causedBy($causer);
            } else {
                $activity->causedByAnonymous();
            }

            $activity->log(self::stringifyMessage($message));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private static function buildProperties(string $level, array $context): array
    {
        return [
            'channel' => 'site',
            'level' => $level,
            'context' => self::normalizeValue($context),
        ];
    }

    private static function stringifyMessage(mixed $message): string
    {
        if (is_string($message)) {
            return $message;
        }

        if ($message instanceof Stringable) {
            return (string) $message;
        }

        if (is_array($message)) {
            return json_encode(self::normalizeValue($message), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }

        if ($message instanceof Throwable) {
            return class_basename($message) . ': ' . $message->getMessage();
        }

        return (string) $message;
    }

    private static function formatEvent(string $level): string
    {
        return ucfirst(strtolower($level));
    }

    private static function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof Throwable) {
            return [
                'class' => $value::class,
                'message' => $value->getMessage(),
                'code' => $value->getCode(),
                'file' => $value->getFile(),
                'line' => $value->getLine(),
            ];
        }

        if ($value instanceof Model) {
            return [
                'class' => $value::class,
                'id' => $value->getKey(),
            ];
        }

        if ($value instanceof Stringable) {
            return (string) $value;
        }

        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = self::normalizeValue($item);
            }

            return $normalized;
        }

        return $value;
    }
}
