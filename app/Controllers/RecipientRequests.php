<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\DocumentService;
use App\Services\EmailNotificationService;
use App\Services\RecipientRequestService;
use App\Services\RecordResolver;
use App\Support\FilterSet;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class RecipientRequests extends BaseController
{
    private const PENDING_PER_PAGE = 12;
    private const APPROVED_PER_PAGE = 10;
    private const HISTORY_PER_PAGE = 10;

    private RecipientRequestService $requestService;
    private EmailNotificationService $emailService;
    private DocumentService $documentService;
    private RecordResolver $recordResolver;

    public function __construct()
    {
        $this->requestService = new RecipientRequestService();
        $this->emailService = new EmailNotificationService();
        $this->documentService = new DocumentService();
        $this->recordResolver = new RecordResolver();
    }

    public function index(): string
    {
        $pendingFilters = $this->sectionFilters('pending_');
        $approvedFilters = $this->sectionFilters('approved_');
        $historyFilters = $this->sectionFilters('history_');

        $pendingPage = $this->paginate(
            $this->requestService->pendingReviewQuery($pendingFilters),
            (int) $pendingFilters['page'],
            self::PENDING_PER_PAGE,
        );

        $approvedPage = $this->paginate(
            $this->requestService->approvedQueueQuery($approvedFilters),
            (int) $approvedFilters['page'],
            self::APPROVED_PER_PAGE,
        );

        $historyPage = $this->paginate(
            $this->requestService->historyQuery($historyFilters),
            (int) $historyFilters['page'],
            self::HISTORY_PER_PAGE,
        );

        $allItems = array_merge(
            $pendingPage['items'],
            $approvedPage['items'],
            $historyPage['items'],
        );

        $userLabels = $this->resolveAuditUsers($allItems);

        return view('admin/recipients', [
            'title' => 'Recipient Requests - DUGO',
            'layout' => $this->layout(),
            'basePath' => $this->basePath('recipients'),
            'queryParams' => $this->request->getGet(),
            'statusLabels' => $this->emailService->statusLabels(),
            'pendingFilters' => $pendingFilters,
            'approvedFilters' => $approvedFilters,
            'historyFilters' => $historyFilters,
            'userLabels' => $userLabels,
            'pendingReviews' => $pendingPage['items'],
            'pendingPager' => $pendingPage,
            'approvedQueue' => $approvedPage['items'],
            'approvedPager' => $approvedPage,
            'history' => $historyPage['items'],
            'historyPager' => $historyPage,
            'pendingCount' => $pendingPage['total'],
            'approvedCount' => $approvedPage['total'],
            'historyCount' => $historyPage['total'],
        ]);
    }

    public function openReview(int $requestId): ResponseInterface
    {
        $userId = current_user_id();

        if ($userId === null) {
            return $this->response->setJSON([
                'ok' => false,
                'message' => 'You must be logged in.',
                'csrf' => $this->csrfPayload(),
            ]);
        }

        try {
            $this->requestService->openReview($requestId, $userId);
            $request = $this->requestService->find($requestId);
        } catch (RuntimeException $exception) {
            return $this->response->setJSON([
                'ok' => false,
                'message' => $exception->getMessage(),
                'csrf' => $this->csrfPayload(),
            ]);
        } catch (Throwable $error) {
            log_message('error', 'openReview Throwable for request ' . $requestId . ': ' . $error->getMessage(), ['error' => $error]);
            return $this->response->setJSON([
                'ok' => false,
                'message' => 'Something went wrong. Please try again.',
                'csrf' => $this->csrfPayload(),
            ]);
        }

        return $this->response->setJSON([
            'ok' => true,
            'status' => (string) $request['status'],
            'status_label' => $this->emailService->statusLabels()[(string) $request['status']] ?? 'Under review',
            'csrf' => $this->csrfPayload(),
        ]);
    }

    public function updateStatus(int $requestId): ResponseInterface
    {
        $rules = [
            'status' => 'required|in_list[under_review,approved,rejected,cancelled,insufficient_stock]',
            'remarks' => self::RULE_REMARKS_OPTIONAL,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $status = (string) $this->request->getPost('status');
        $remarks = trim((string) $this->request->getPost('remarks'));
        $errorPath = $this->basePath('recipients');

        try {
            $this->requestService->transitionStatus($requestId, $status, $remarks, current_user_id());
        } catch (RuntimeException $exception) {
            return redirect_with_error($errorPath, $exception->getMessage());
        } catch (Throwable) {
            return redirect_with_error($errorPath, 'Something went wrong. Please try again.');
        }

        return redirect_with_success($this->basePath('recipients'), 'Recipient request updated.');
    }

    public function fulfill(int $requestId): ResponseInterface
    {
        if (! $this->validate(['remarks' => self::RULE_REMARKS_OPTIONAL])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $remarks = trim((string) $this->request->getPost('remarks'));
        $errorPath = $this->basePath('recipients');

        try {
            $this->requestService->fulfill($requestId, $remarks, current_user_id());
        } catch (RuntimeException $exception) {
            return redirect_with_error($errorPath, $exception->getMessage());
        } catch (Throwable) {
            return redirect_with_error($errorPath, 'Something went wrong. Please try again.');
        }

        return redirect_with_success($this->basePath('recipients'), 'Recipient request fulfilled and inventory updated.');
    }

    public function document(int $requestId): DownloadResponse|ResponseInterface
    {
        $request = $this->requestService->find($requestId);
        $relativePath = (string) ($request['hospital_request_form_path'] ?? '');
        $file = $this->documentService->resolveSafePath($relativePath);

        if ($file === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Request document was not found.');
        }

        return $this->response
            ->download($file['absolute_path'], null, true)
            ->setFileName($file['filename'])
            ->inline();
    }

    /**
     * @return array<string, mixed>
     */
    private function paginate(\App\Models\RecipientRequestModel $model, int $page, int $perPage): array
    {
        return $this->paginateBuilder($model->builder(), $page, $perPage);
    }

    /**
     * @return array{search:string, blood_type:string, page:int}
     */
    private function sectionFilters(string $prefix): array
    {
        return (new FilterSet($this->request, [
            'page' => ['validate' => 'page', 'default' => 1],
            'search' => [],
            'blood_type' => ['allowed' => blood_types()],
        ], $prefix))->parse();
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return array<int, string>
     */
    private function resolveAuditUsers(array $items): array
    {
        $ids = [];

        foreach ($items as $item) {
            if (! empty($item['reviewed_by'])) {
                $ids[] = (int) $item['reviewed_by'];
            }
            if (! empty($item['status_updated_by'])) {
                $ids[] = (int) $item['status_updated_by'];
            }
            if (! empty($item['fulfilled_by'])) {
                $ids[] = (int) $item['fulfilled_by'];
            }
        }

        return $this->recordResolver->resolveUsers($ids);
    }

    /**
     * @return array{name:string, hash:string}
     */
    private function csrfPayload(): array
    {
        return [
            'name' => csrf_token(),
            'hash' => csrf_hash(),
        ];
    }
}
