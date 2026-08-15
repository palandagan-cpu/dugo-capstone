<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\ThrottleConfig;

class ThrottleFilter implements FilterInterface
{
    public function before(
        RequestInterface $request,
        $arguments = null,
    ): ?ResponseInterface {
        /** @var ThrottleConfig $throttleConfig */
        $throttleConfig = config('ThrottleConfig');
        $route = ltrim($request->getUri()->getPath(), "/");
        $ip = $request->getIPAddress();
        $method = strtolower($request->getMethod());
        $throttler = service("throttler");
        $safeIp = md5($ip);

        // Global daily cap per IP
        $dailyKey = "throttle-daily-{$safeIp}";
        if (
            !$throttler->check(
                $dailyKey,
                $throttleConfig->dailyCap,
                $this->timeWindow("day"),
            )
        ) {
            return $this->respondWithRateLimit($request);
        }

        $group = $this->resolveGroup($route, $method);

        if ($group === null) {
            return null;
        }

        $config = $throttleConfig->limits[$group];

        $sessionId = md5(session_id() ?: $ip);
        $key = "throttle-{$group}-{$safeIp}-{$sessionId}";

        if (
            !$throttler->check(
                $key,
                $config["rate"],
                $this->timeWindow($config["window"]),
            )
        ) {
            return $this->respondWithRateLimit($request);
        }

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null,
    ): ?ResponseInterface {
        return null;
    }

    private function resolveGroup(string $route, string $method): ?string
    {
        if ($route === "request-blood" && $method === "post") {
            return "publicpost";
        }

        if (
            in_array($route, ["register", "login", "forgot-password"], true) &&
            $method === "post"
        ) {
            return "auth";
        }

        if (str_starts_with($route, "staff/scanner") && $method === "post") {
            return "scanner";
        }

        if ($route === "staff/check-in" && $method === "post") {
            return "scanner";
        }

        if (str_starts_with($route, "chatbot/ask")) {
            return "publicpost";
        }

        if ($method === "post" && str_starts_with($route, "admin/appointment-reviews")) {
            return "adminwrite";
        }

        if ($method === "post" && str_starts_with($route, "admin/donations")) {
            return "adminwrite";
        }

        if ($method === "post" && str_starts_with($route, "staff/donations")) {
            return "adminwrite";
        }

        if ($method === "post" && str_starts_with($route, "admin/inventory")) {
            return "adminwrite";
        }

        if ($method === "post" && str_starts_with($route, "staff/inventory")) {
            return "adminwrite";
        }

        if ($method === "get" && $this->isPublicGet($route)) {
            return "publicget";
        }

        if ($method === "get" && str_starts_with($route, "admin/analytics")) {
            return "adminread";
        }

        if ($method === "get" && str_starts_with($route, "notifications")) {
            return "adminread";
        }

        // Default: any unrecognized POST gets a defensive throttle
        if ($method === "post") {
            return "adminwrite";
        }

        return null;
    }

    private function isPublicGet(string $route): bool
    {
        return in_array(
            $route,
            [
                "",
                "faqs",
                "request-blood",
                "register",
                "forgot-password",
                "login",
            ],
            true,
        );
    }

    private function timeWindow(string $group): int
    {
        return match ($group) {
            "minute" => 60,
            "hour" => 3600,
            "day" => 86400,
            default => 60,
        };
    }

    private function respondWithRateLimit(
        RequestInterface $request,
    ): ResponseInterface {
        if (
            $request->isAJAX() ||
            $request->getHeaderLine("Accept") === "application/json"
        ) {
            return service("response")
                ->setStatusCode(429)
                ->setJSON([
                    "success" => false,
                    "message" =>
                        "Too many requests. Please wait a moment before trying again.",
                ]);
        }

        // POST: redirect back to avoid CSRF token reuse on browser refresh
        if ($request->is("post")) {
            return redirect()
                ->back()
                ->with(
                    "error",
                    "Too many requests. Please wait a moment before trying again.",
                );
        }

        // GET: show 429 page directly
        $html =
            "<!DOCTYPE html><html><head><title>429 Too Many Requests</title>" .
            '<meta name="viewport" content="width=device-width, initial-scale=1.0">' .
            "<style>body{font-family:sans-serif;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;background:#fafafa;color:#333}" .
            ".box{text-align:center;padding:2rem;max-width:90vw}</style></head>" .
            '<body><div class="box"><h1>429</h1><p>Too many requests. Please wait a moment before trying again.</p></div></body></html>';

        return service("response")
            ->setStatusCode(429)
            ->setHeader("Retry-After", "60")
            ->setBody($html);
    }
}
