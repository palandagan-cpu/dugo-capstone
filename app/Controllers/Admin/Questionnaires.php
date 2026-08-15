<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\QuestionnaireService;
use CodeIgniter\HTTP\ResponseInterface;

class Questionnaires extends BaseController
{
    private QuestionnaireService $questionnaireService;

    public function __construct()
    {
        $this->questionnaireService = new QuestionnaireService();
    }

    public function index(): string
    {
        return view('admin/questionnaires', [
            'sets' => $this->questionnaireService->sets(),
        ]);
    }

    public function addQuestion(): ResponseInterface
    {
        $rules = [
            'donation_type' => 'required|in_list[first_time,regular]',
            'question_text' => 'required|min_length[5]|max_length[1000]',
            'expected_answer' => 'required|in_list[yes,no]',
            'failure_result' => 'required|in_list[deferred,needs_review]',
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $this->questionnaireService->addQuestion(
            (string) $this->request->getPost('donation_type'),
            trim((string) $this->request->getPost('question_text')),
            (string) $this->request->getPost('expected_answer'),
            (string) $this->request->getPost('failure_result'),
        );

        return redirect()->to('/admin/questionnaires')->with('message', 'Question added successfully.');
    }

    public function updateQuestion(int $questionId): ResponseInterface
    {
        if ($this->questionnaireService->findQuestion($questionId) === null) {
            return redirect_with_error('/admin/questionnaires', 'Question not found.');
        }

        $rules = [
            'question_text' => 'required|min_length[5]|max_length[1000]',
            'expected_answer' => 'required|in_list[yes,no]',
            'failure_result' => 'required|in_list[deferred,needs_review]',
            'sort_order' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[999]',
            'is_required' => 'permit_empty|in_list[1]',
            'is_active' => 'permit_empty|in_list[1]',
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $this->questionnaireService->updateQuestion(
            $questionId,
            trim((string) $this->request->getPost('question_text')),
            (string) $this->request->getPost('expected_answer'),
            (string) $this->request->getPost('failure_result'),
            (int) $this->request->getPost('sort_order'),
            $this->request->getPost('is_required') === '1',
            $this->request->getPost('is_active') === '1',
        );

        return redirect()->to('/admin/questionnaires')->with('message', 'Question updated successfully.');
    }

    public function deleteQuestion(int $questionId): ResponseInterface
    {
        if ($this->questionnaireService->findQuestion($questionId) === null) {
            return redirect_with_error('/admin/questionnaires', 'Question not found.');
        }

        $this->questionnaireService->deleteQuestion($questionId);

        return redirect()->to('/admin/questionnaires')->with('message', 'Question removed successfully.');
    }
}
