<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Config\TurnstileConfig;

/**
 * @internal
 */
final class TurnstileTest extends CIUnitTestCase
{
    private TurnstileConfig $config;

    protected function setUp(): void
    {
        parent::setUp();

        helper('turnstile');

        $this->config = config(TurnstileConfig::class);

        $db = db_connect();
        $db->query('CREATE TABLE IF NOT EXISTS db_security_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            event_type TEXT NOT NULL,
            user_id INTEGER,
            ip_address TEXT NOT NULL,
            user_agent TEXT NOT NULL,
            details TEXT,
            created_at TEXT NOT NULL
        )');
    }

    protected function tearDown(): void
    {
        $this->config->siteKey  = '';
        $this->config->secretKey = '';

        $db = db_connect();
        $db->query('DROP TABLE IF EXISTS db_security_log');
    }

    public function testVerifyReturnsFalseWhenSecretKeyIsEmpty(): void
    {
        $this->config->secretKey = '';

        $this->assertFalse(turnstile_verify());
    }

    public function testVerifyReturnsFalseWhenTokenIsEmpty(): void
    {
        $this->config->secretKey = 'test-secret';

        $request = service('request');
        $request->setGlobal('post', ['cf-turnstile-response' => '']);

        $this->assertFalse(turnstile_verify());
    }

    public function testVerifyReturnsFalseWhenTokenIsMissing(): void
    {
        $this->config->secretKey = 'test-secret';

        $request = service('request');
        $request->setGlobal('post', []);

        $this->assertFalse(turnstile_verify());
    }

    public function testRenderReturnsHtmlCommentWhenSiteKeyIsEmpty(): void
    {
        $this->config->siteKey = '';

        $html = turnstile_render();

        $this->assertStringContainsString('<!-- Turnstile disabled (no site key) -->', $html);
    }

    public function testRenderReturnsWidgetHtmlWhenSiteKeyIsConfigured(): void
    {
        $this->config->siteKey = '0x4AAAAAAA';
        $this->config->theme   = 'light';
        $this->config->size    = 'compact';

        $html = turnstile_render();

        $this->assertStringContainsString('class="cf-turnstile', $html);
        $this->assertStringContainsString('data-sitekey="0x4AAAAAAA"', $html);
        $this->assertStringContainsString('data-theme="light"', $html);
        $this->assertStringContainsString('data-size="compact"', $html);
    }
}
