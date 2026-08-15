<?php

declare(strict_types=1);

namespace App\Authentication\Actions;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Authentication\Actions\ActionInterface;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Entities\UserIdentity;
use CodeIgniter\Shield\Exceptions\LogicException;
use CodeIgniter\Shield\Exceptions\RuntimeException;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Traits\Viewable;
use Config\ThrottleConfig;

class RateLimitedEmailActivator implements ActionInterface
{
    use Viewable;

    private string $type = Session::ID_TYPE_EMAIL_ACTIVATE;

    public function show(): string
    {
        /** @var Session $authenticator */
        $authenticator = auth("session")->getAuthenticator();

        $user = $authenticator->getPendingUser();
        if ($user === null) {
            throw new RuntimeException("Cannot get the pending login User.");
        }

        $userEmail = $user->email;
        if ($userEmail === null) {
            throw new LogicException(
                "Email Activation needs user email address. user_id: " .
                    $user->id,
            );
        }

        if (!$this->canSendCode($user)) {
            session()->setFlashdata(
                "message",
                "A verification code was already sent. Please wait before requesting another one.",
            );

            return $this->view(
                setting("Auth.views")["action_email_activate_show"],
                ["user" => $user],
            );
        }

        $code = $this->createIdentity($user);

        /** @var IncomingRequest $request */
        $request = service("request");

        $ipAddress = $request->getIPAddress();
        $userAgent = (string) $request->getUserAgent();
        $date = Time::now()->toDateTimeString();

        helper("email");
        $email = emailer(["mailType" => "html"])->setFrom(
            setting("Email.fromEmail"),
            setting("Email.fromName") ?? "",
        );
        $email->setTo($userEmail);
        $email->setSubject(lang("Auth.emailActivateSubject"));
        $email->setMessage(
            $this->view(
                setting("Auth.views")["action_email_activate_email"],
                [
                    "code" => $code,
                    "user" => $user,
                    "ipAddress" => $ipAddress,
                    "userAgent" => $userAgent,
                    "date" => $date,
                ],
                ["debug" => false],
            ),
        );

        if ($email->send(false) === false) {
            throw new RuntimeException(
                "Cannot send email for user: " .
                    $user->email .
                    "\n" .
                    $email->printDebugger(["headers"]),
            );
        }

        $email->clear();

        return $this->view(
            setting("Auth.views")["action_email_activate_show"],
            ["user" => $user],
        );
    }

    public function handle(IncomingRequest $request): never
    {
        throw new PageNotFoundException();
    }

    /**
     * @return RedirectResponse|string
     */
    public function verify(IncomingRequest $request)
    {
        /** @var Session $authenticator */
        $authenticator = auth("session")->getAuthenticator();

        $user = $authenticator->getPendingUser();
        if ($user === null) {
            throw new RuntimeException("Cannot get the pending login User.");
        }

        if (!$this->canAttemptVerification($user, $request)) {
            return redirect()
                ->route("auth-action-show")
                ->with(
                    "error",
                    "Too many verification attempts. Please wait a few minutes before trying again.",
                );
        }

        $postedToken = (string) $request->getVar("token");
        $identity = $this->getIdentity($user);

        if (!$authenticator->checkAction($identity, $postedToken)) {
            return redirect()
                ->route("auth-action-show")
                ->with("error", lang("Auth.invalidActivateToken"));
        }

        $user = $authenticator->getUser();
        $user->activate();

        return redirect()
            ->to(config("Auth")->registerRedirect())
            ->with("message", lang("Auth.registerSuccess"));
    }

    public function createIdentity(User $user): string
    {
        /** @var UserIdentityModel $identityModel */
        $identityModel = model(UserIdentityModel::class);

        $identityModel->deleteIdentitiesByType($user, $this->type);

        $generator = static fn(): string => random_string("nozero", 6);

        return $identityModel->createCodeIdentity(
            $user,
            [
                "type" => $this->type,
                "name" => "register",
                "extra" => lang("Auth.needVerification"),
            ],
            $generator,
        );
    }

    public function getType(): string
    {
        return $this->type;
    }

    private function canSendCode(User $user): bool
    {
        /** @var ThrottleConfig $throttleConfig */
        $throttleConfig = config('ThrottleConfig');

        return service("throttler")->check(
            $this->throttleKey("send", (string) $user->id),
            $throttleConfig->verificationSendLimit,
            $throttleConfig->verificationSendWindow,
        );
    }

    private function canAttemptVerification(
        User $user,
        IncomingRequest $request,
    ): bool {
        /** @var ThrottleConfig $throttleConfig */
        $throttleConfig = config('ThrottleConfig');

        return service("throttler")->check(
            $this->throttleKey(
                "verify",
                (string) $user->id . ":" . $request->getIPAddress(),
            ),
            $throttleConfig->verificationAttemptLimit,
            $throttleConfig->verificationAttemptWindow,
        );
    }

    private function throttleKey(string $action, string $identifier): string
    {
        return "email-activation-" .
            $action .
            "-" .
            hash("sha256", $identifier);
    }

    private function getIdentity(User $user): ?UserIdentity
    {
        /** @var UserIdentityModel $identityModel */
        $identityModel = model(UserIdentityModel::class);

        return $identityModel->getIdentityByType($user, $this->type);
    }
}
