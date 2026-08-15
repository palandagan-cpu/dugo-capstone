<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AccountService;
use App\Services\SecurityAuditService;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\ResponseInterface;

class Auth extends BaseController
{
    private AccountService $accounts;

    public function __construct()
    {
        $this->accounts = new AccountService();
    }

    public function register(): ResponseInterface|string
    {
        if (is_logged_in()) {
            return redirect()->to(dashboard_path_for(current_account_type()));
        }

        return view('auth/register');
    }

    public function attemptRegister(): ResponseInterface|string
    {
        if (auth()->loggedIn()) {
            return redirect()->to(dashboard_path_for(current_account_type()));
        }

        $rules = [
            'first_name' => self::RULE_NAME,
            'last_name' => self::RULE_NAME,
            'email' => self::RULE_EMAIL,
            'password' => self::RULE_PASSWORD,
            'password_confirm' => 'required|matches[password]',
            'blood_type' => 'required|' . blood_type_in_list_rule(true),
            'contact' => self::RULE_CONTACT_REQUIRED,
            'address' => self::RULE_ADDRESS,
        ];

        if (! $this->validate($rules)) {
            if (filter_var($_SERVER['E2E_TEST_MODE'] ?? getenv('E2E_TEST_MODE') ?? false, FILTER_VALIDATE_BOOL)) {
                return view('auth/register', [
                    'errors' => $this->validator?->getErrors() ?? [],
                    'formValues' => $this->request->getPost(),
                ]);
            }

            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        try {
            $result = $this->accounts->registerDonor(
                $email,
                (string) $this->request->getPost('password'),
                trim((string) $this->request->getPost('first_name')),
                trim((string) $this->request->getPost('last_name')),
                (string) $this->request->getPost('blood_type'),
                trim((string) $this->request->getPost('address')),
                trim((string) $this->request->getPost('contact')),
            );
        } catch (\RuntimeException $e) {
            SecurityAuditService::log('registration_failed', null, (string) $this->request->getIPAddress(), (string) $this->request->getUserAgent()->getAgentString(), $e->getMessage());

            return redirect()->back()->withInput()->with('errors', [
                'email' => $e->getMessage(),
            ]);
        }

        $user = $result['user'];

        Events::trigger('register', $user);

        /** @var \CodeIgniter\Shield\Authentication\Authenticators\Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();
        $authenticator->startLogin($user);

        if ($authenticator->startUpAction('register', $user)) {
            return redirect()->route('auth-action-show');
        }

        $user->activate();
        $authenticator->completeLogin($user);

        return redirect()->to(dashboard_path_for(current_account_type()))->with('message', 'Registration successful.');
    }

    public function dashboard(): ResponseInterface|string
    {
        return redirect()->to(dashboard_path_for(current_account_type()));
    }

    public function cancelVerification(): ResponseInterface
    {
        auth()->logout();

        return redirect()->to('/login')->with('message', 'Sign in when you are ready to verify your account.');
    }
}
