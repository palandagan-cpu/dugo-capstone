<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DonorHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        helper('donor');
    }

    public function testQrTokenDoesNotExposePersonalData(): void
    {
        $token = generate_qr_token();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }

    public function testReferenceCodesUsePrefix(): void
    {
        $code = generate_reference_code('req');

        $this->assertMatchesRegularExpression('/^REQ-\d{6}-[A-F0-9]{6}$/', $code);
    }
}
