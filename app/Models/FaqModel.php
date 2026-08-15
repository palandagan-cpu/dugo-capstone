<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class FaqModel extends Model
{
    protected $table            = 'faqs';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps     = true;

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'question' => 'required|max_length[2000]',
        'answer'   => 'required|max_length[5000]',
        'category' => 'required|max_length[100]',
        'language' => 'permit_empty|max_length[20]',
        'is_active' => 'permit_empty|in_list[0,1]',
        'sort_order' => 'permit_empty|integer',
    ];

    protected $allowedFields = [
        'question',
        'answer',
        'category',
        'language',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    /**
     * Get active FAQs grouped by category, ordered by sort_order.
     *
     * @return list<array<string, mixed>>
     */
    public function findActivePublic(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('category', 'ASC')
            ->findAll();
    }

    /**
     * Group active FAQs by category.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function findActiveGrouped(): array
    {
        $faqs     = $this->findActivePublic();
        $grouped  = [];

        foreach ($faqs as $faq) {
            $cat = (string) $faq['category'];

            if (! isset($grouped[$cat])) {
                $grouped[$cat] = [];
            }

            $grouped[$cat][] = $faq;
        }

        return $grouped;
    }

    /**
     * Get active FAQs for chatbot context (question + answer only, limited).
     *
     * @return list<array{question: string, answer: string, category: string}>
     */
    public function findForChatbotContext(int $limit = 30): array
    {
        $rows = $this->select('question, answer, category')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->limit($limit)
            ->findAll();

        return array_map(static fn(array $row): array => [
            'question' => (string) $row['question'],
            'answer'   => (string) $row['answer'],
            'category' => (string) $row['category'],
        ], $rows);
    }

    public function countActive(): int
    {
        return $this->where('is_active', 1)->countAllResults();
    }

    public function maxSortOrder(): int
    {
        $result = $this->selectMax('sort_order')->get()->getRowArray();

        return (int) ($result['sort_order'] ?? 0);
    }

    /**
     * Bulk update sort_order for multiple FAQs inside a transaction.
     *
     * @param list<array{id: int, sort_order: int}> $items
     * @return bool
     */
    public function bulkUpdateSortOrder(array $items): bool
    {
        $db = \Config\Database::connect();
        $db->transStart();

        foreach ($items as $item) {
            $id        = (int) ($item['id'] ?? 0);
            $sortOrder = (int) ($item['sort_order'] ?? 0);

            if ($id > 0) {
                $this->update($id, ['sort_order' => $sortOrder]);
            }
        }

        $db->transComplete();

        return $db->transStatus();
    }
}
