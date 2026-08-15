<?php

declare(strict_types=1);

namespace App\Controllers;

use Config\ChatbotConfig;
use App\Models\BloodDriveEventModel;
use App\Models\FaqModel;
use App\Services\ChatbotSanitizer;
use App\Services\GeminiChatService;
use CodeIgniter\HTTP\ResponseInterface;

class ChatbotController extends BaseController
{
    private GeminiChatService $gemini;

    private ChatbotConfig $config;

    public function __construct()
    {
        $this->gemini = new GeminiChatService();
        $this->config = config('ChatbotConfig');
    }

    public function ask(): ResponseInterface
    {
        $message = trim((string) $this->request->getPost('message'));
        mb_internal_encoding('UTF-8');

        if (! $this->validate(['message' => 'required|max_length[' . $this->config->maxMessageLength . ']'])) {
            return $this->jsonResponse(
                false,
                $message === '' ? $this->config->emptyMessageReply : $this->config->tooLongReply,
            );
        }

        $message = ChatbotSanitizer::sanitize($message);

        if (ChatbotSanitizer::isStockQuestion($message)) {
            return $this->jsonResponse(true, $this->config->safeStockReply);
        }

        if (! $this->gemini->isConfigured()) {
            return $this->jsonResponse(false, $this->config->fallbackReply);
        }

        $reply = $this->gemini->ask(
            $message,
            $this->config->systemInstruction,
            $this->buildContext(),
        );

        if ($reply === '') {
            return $this->jsonResponse(false, $this->config->fallbackReply);
        }

        return $this->jsonResponse(true, $reply);
    }

    /**
     * Build public-safe context from FAQs and upcoming events.
     *
     * @return list<array{question: string, answer: string, category: string}>
     */
    private function buildContext(): array
    {
        $context = [];

        $faqModel = new FaqModel();
        $faqs     = $faqModel->findForChatbotContext($this->config->contextFaqLimit);

        foreach ($faqs as $faq) {
            $context[] = $faq;
        }

        $eventModel = new BloodDriveEventModel();
        $events     = $eventModel->select('title, event_date, start_time, end_time, location')
            ->whereIn('status', ['approved', 'upcoming', 'ongoing'])
            ->where('event_date >=', date('Y-m-d'))
            ->orderBy('event_date', 'ASC')
            ->limit($this->config->contextEventLimit)
            ->findAll();

        foreach ($events as $event) {
            $dateFormatted = date('F j, Y', strtotime((string) $event['event_date']));
            $context[]     = [
                'question' => "Event: {$event['title']} on {$dateFormatted}",
                'answer'   => "{$dateFormatted}, {$event['start_time']}-{$event['end_time']}, {$event['location']}",
                'category' => 'events',
            ];
        }

        return $context;
    }

    private function jsonResponse(bool $success, string $reply): ResponseInterface
    {
        return $this->response->setJSON([
            'success' => $success,
            'reply'   => $reply,
            'csrf'    => [
                'name' => csrf_token(),
                'hash' => csrf_hash(),
            ],
        ]);
    }
}
