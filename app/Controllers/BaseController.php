<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AccountCredentialService;
use App\Support\QueryHelper;
use CodeIgniter\Controller;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Model;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected const RULE_ADDRESS = 'required|min_length[5]|max_length[255]';
    protected const RULE_NAME = 'required|min_length[2]|max_length[80]|regex_match[/^[\p{L}\s\-\'\.]+$/u]';
    protected const RULE_EMAIL = 'required|valid_email|max_length[254]';
    protected const PH_PHONE_REGEX = '/^(?:\+63|63|0)?[ -]?\(?0?9\d{2}\)?[ -]?\d{3}[ -]?\d{4}$|^(?:\+63|63|0)?[ -]?\(?0?[2-9]\d{0,2}\)?[ -]?\d{3,4}[ -]?\d{4}$/';
    protected const RULE_CONTACT_REQUIRED = 'required|min_length[7]|max_length[40]|regex_match[' . self::PH_PHONE_REGEX . ']';
    protected const RULE_CONTACT_OPTIONAL = 'permit_empty|max_length[40]|regex_match[' . self::PH_PHONE_REGEX . ']';
    protected const RULE_REMARKS_OPTIONAL = 'permit_empty|max_length[1000]';
    protected const RULE_PASSWORD = 'required|max_length[255]|strong_password[]';

    protected const FLASH_SUCCESS = 'message';
    protected const FLASH_ERROR = 'error';
    protected const FLASH_ERRORS = 'errors';

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        $this->helpers = ['form', 'url', 'auth', 'donor', 'inventory', 'response', 'upload', 'format'];

        parent::initController($request, $response, $logger);
    }

    protected function paginateBuilder(BaseBuilder $builder, int $page, int $perPage): array
    {
        return QueryHelper::paginateBuilder($builder, $page, $perPage);
    }

    protected function nullablePost(string $key): ?string
    {
        $value = trim((string) $this->request->getPost($key));

        return $value === '' ? null : $value;
    }

    protected function validDate(string $value): string
    {
        return QueryHelper::validDate($value);
    }

    protected function layout(): string
    {
        return auth()->user()?->inGroup('admin') ? 'layouts/Admin' : 'layouts/Staff';
    }

    protected function basePath(string $segment): string
    {
        return auth()->user()?->inGroup('admin')
            ? '/admin/' . $segment
            : '/staff/' . $segment;
    }

    protected function returnPath(string $default, string ...$allowed): string
    {
        $returnTo = (string) $this->request->getPost('return_to');
        $parts = parse_url($returnTo);
        $path = '/' . trim((string) ($parts['path'] ?? ''), '/');

        if ($allowed !== [] && ! in_array($path, $allowed, true)) {
            return $default;
        }

        $query = (string) ($parts['query'] ?? '');

        return $query === '' ? $path : $path . '?' . $query;
    }

    protected function uniqueCode(Model $model, string $field, string $prefix): string
    {
        return (new \App\Services\CodeGeneratorService())->uniqueCode($model, $field, $prefix);
    }

    protected function updatePasswordWithRedirect(string $successPath): ResponseInterface
    {
        if (! $this->validate($this->passwordRules())) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $userId = current_user_id();

        if ($userId === null || ! (new AccountCredentialService())->updatePassword(
            $userId,
            (string) $this->request->getPost('current_password'),
            (string) $this->request->getPost('password'),
        )) {
            return redirect()->back()->with('errors', [
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        return redirect()->to($successPath)->with('message', 'Your password has been updated.');
    }

    /**
     * @param array{absolute_path: string, original_filename: string}|null $file
     */
    protected function serveDocument(?array $file): \CodeIgniter\HTTP\DownloadResponse
    {
        if ($file === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Document not found.');
        }

        return $this->response
            ->download($file['absolute_path'], null, true)
            ->setFileName($file['original_filename'])
            ->inline();
    }

    protected function applyAccessFilter(\CodeIgniter\Database\BaseBuilder $builder, string $access): void
    {
        QueryHelper::applyAccessFilter($builder, $access);
    }

    protected function rejectIfEmailExists(string $email, ?int $exceptUserId = null): ?\CodeIgniter\HTTP\RedirectResponse
    {
        if ((new \App\Services\AccountCredentialService())->emailExists($email, $exceptUserId)) {
            return redirect()->back()->with('errors', ['email' => 'This email is already registered.']);
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    protected function passwordRules(): array
    {
        return [
            'current_password' => 'required|max_length[255]',
            'password' => 'required|max_length[255]|strong_password[]',
            'password_confirm' => 'required|matches[password]',
        ];
    }
}
