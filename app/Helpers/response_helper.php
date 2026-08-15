<?php

declare(strict_types=1);

use CodeIgniter\HTTP\RedirectResponse;

if (! function_exists('redirect_with_success')) {
    /**
     * Flash success message to session. Key: 'message'.
     */
    function redirect_with_success(string $path, string $message): RedirectResponse
    {
        return redirect()->to($path)->with('message', $message);
    }
}

if (! function_exists('redirect_with_error')) {
    /**
     * Flash error message to session. Key: 'error'.
     */
    function redirect_with_error(string $path, string $message): RedirectResponse
    {
        return redirect()->to($path)->with('error', $message);
    }
}

if (! function_exists('redirect_back_with_errors')) {
    /**
     * Flash validation errors to session. Key: 'errors'.
     *
     * @param array<string, string> $errors
     */
    function redirect_back_with_errors(array $errors): RedirectResponse
    {
        return redirect()->back()->withInput()->with('errors', $errors);
    }
}
