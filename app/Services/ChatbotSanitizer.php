<?php

declare(strict_types=1);

namespace App\Services;

class ChatbotSanitizer
{
    /**
     * @var list<string>
     */
    private const PATTERNS = [
        '/ignore\s+(all\s+)?(previous|prior|above|earlier)\s+instructions?/i',
        '/you\s+are\s+now\b/i',
        '/act\s+as\b/i',
        '/pretend\s+(you\s+are|to\s+be)\b/i',
        '/disregard\b/i',
        '/new\s+instructions?:/i',
        '/system\s*prompt/i',
        '/reveal\s+(your|the)\s+(instructions?|prompt|rules?)/i',
        '/what\s+(are|is)\s+your\s+(system\s+)?(instructions?|prompt|rules?)/i',
    ];

    public static function sanitize(string $input): string
    {
        return preg_replace(self::PATTERNS, '[redacted]', $input) ?? $input;
    }

    public static function isStockQuestion(string $message): bool
    {
        $lower   = strtolower($message);
        $keywords = config('ChatbotConfig')->stockKeywords;

        foreach ($keywords as $keyword) {
            if (str_contains($lower, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
