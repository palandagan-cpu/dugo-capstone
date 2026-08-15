<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AuthHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        helper('auth');
    }

    public function testDashboardPathForKnownAccountTypes(): void
    {
        $this->assertSame('/admin/dashboard', dashboard_path_for('admin'));
        $this->assertSame('/staff/dashboard', dashboard_path_for('staff'));
        $this->assertSame('/dashboard', dashboard_path_for('donor'));
        $this->assertSame('/organization/dashboard', dashboard_path_for('organization'));
    }

    public function testDashboardPathForUnknownAccountTypeFallsBackToLanding(): void
    {
        $this->assertSame('/', dashboard_path_for(null));
        $this->assertSame('/', dashboard_path_for('unknown'));
    }
}
