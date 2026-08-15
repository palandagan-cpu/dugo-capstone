<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\FaqModel;
use CodeIgniter\HTTP\ResponseInterface;

class FaqController extends BaseController
{
    /**
     * AJAX endpoint to reorder FAQs via drag-and-drop.
     */
    public function reorder(): ResponseInterface
    {
        $model = new FaqModel();
        $body  = json_decode($this->request->getBody(), true);
        $items = is_array($body) ? ($body['items'] ?? []) : [];

        if (! is_array($items)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Invalid payload.',
            ]);
        }

        $valid = [];
        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['id'], $item['sort_order'])) {
                continue;
            }

            $id = filter_var($item['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $sortOrder = filter_var($item['sort_order'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

            if ($id === false || $sortOrder === false) {
                continue;
            }

            $valid[] = ['id' => $id, 'sort_order' => $sortOrder];
        }

        if ($valid === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Each item must have a valid id and sort_order.',
            ]);
        }

        $model->bulkUpdateSortOrder($valid);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'FAQ order updated.',
        ]);
    }

    public function index(): string
    {
        $model  = new FaqModel();
        $faqs   = $model->orderBy('sort_order', 'ASC')
            ->orderBy('category', 'ASC')
            ->findAll();

        return view('admin/faqs', [
            'title' => 'Manage FAQs',
            'faqs'  => $faqs,
            'queryParams' => $this->request->getGet(),
        ]);
    }

    public function store(): ResponseInterface
    {
        $model = new FaqModel();

        if (! $this->validate([
            'question'  => 'required|max_length[2000]',
            'answer'    => 'required|max_length[5000]',
            'category'  => 'required|max_length[100]',
            'language'  => 'permit_empty|max_length[20]',
            'is_active' => 'permit_empty|in_list[0,1]',
        ])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $data = [
            'question'   => trim((string) $this->request->getPost('question')),
            'answer'     => trim((string) $this->request->getPost('answer')),
            'category'   => trim((string) $this->request->getPost('category')),
            'language'   => trim((string) $this->request->getPost('language')) ?: 'en',
            'is_active'  => (int) $this->request->getPost('is_active') ?: 0,
            'sort_order' => $model->maxSortOrder() + 1,
            'created_by' => current_user_id(),
        ];

        $model->insert($data);

        return redirect()->to('/admin/faqs')->with('message', 'FAQ created successfully.');
    }

    public function update(int $id): ResponseInterface
    {
        $model = new FaqModel();

        if ($model->find($id) === null) {
            return redirect_with_error('/admin/faqs', 'FAQ not found.');
        }

        if (! $this->validate([
            'question'  => 'required|max_length[2000]',
            'answer'    => 'required|max_length[5000]',
            'category'  => 'required|max_length[100]',
            'language'  => 'permit_empty|max_length[20]',
            'is_active' => 'permit_empty|in_list[0,1]',
        ])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $data = [
            'question'   => trim((string) $this->request->getPost('question')),
            'answer'     => trim((string) $this->request->getPost('answer')),
            'category'   => trim((string) $this->request->getPost('category')),
            'language'   => trim((string) $this->request->getPost('language')) ?: 'en',
            'is_active'  => (int) $this->request->getPost('is_active') ?: 0,
            'updated_by' => current_user_id(),
        ];

        $model->update($id, $data);

        return redirect()->to('/admin/faqs')->with('message', 'FAQ updated successfully.');
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new FaqModel();

        if ($model->find($id) === null) {
            return redirect_with_error('/admin/faqs', 'FAQ not found.');
        }

        $model->delete($id);

        return redirect()->to('/admin/faqs')->with('message', 'FAQ deleted successfully.');
    }
}
