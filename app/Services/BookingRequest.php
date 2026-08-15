<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Value object representing a donor's booking request.
 */
class BookingRequest
{
    /**
     * @param array<string, mixed> $profile Donor profile data
     * @param array<string, mixed> $event Blood drive event data
     * @param array<string, mixed> $questionnaire Active questionnaire data
     * @param list<array<string, mixed>> $questions Active questionnaire questions
     * @param array<int, string> $answers Question ID => answer ('yes'/'no')
     */
    public function __construct(
        public readonly array $profile,
        public readonly array $event,
        public readonly array $questionnaire,
        public readonly string $donationType,
        public readonly array $questions,
        public readonly string $scheduledTime,
        public readonly bool $hasDocumentOnFile,
        public readonly array $answers,
    ) {}

    public function donorProfileId(): int
    {
        return (int) $this->profile['id'];
    }

    public function eventId(): int
    {
        return (int) $this->event['id'];
    }

    public function questionnaireId(): int
    {
        return (int) $this->questionnaire['id'];
    }

    public function isFirstTime(): bool
    {
        return $this->donationType === 'first_time';
    }
}
