<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class TurnstileFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if (! $request->is('post')) {
            return null;
        }

        if (ENVIRONMENT === 'testing' || getenv('E2E_TEST_MODE') === '1' || env('E2E_TEST_MODE') === '1') {
            return null;
        }

        if (! turnstile_verify()) {
            if ($request->isAJAX() || $request->getHeaderLine('Accept') === 'application/json') {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Security check failed. Please wait for the verification to complete.',
                    ]);
            }

            return redirect()->back()->withInput()->with('errors', [
                'captcha' => 'Security check failed. Please try again.',
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        // Nothing to do.
    }
}
