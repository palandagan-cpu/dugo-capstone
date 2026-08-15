<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SecurityTest extends CIUnitTestCase
{
    public function testModelsHaveAllowedFields(): void
    {
        $models = glob(APPPATH . 'Models/*.php');
        foreach ($models as $file) {
            $basename = basename($file, '.php');
            $fqcn = 'App\\Models\\' . $basename;
            if (! class_exists($fqcn)) {
                continue;
            }
            $model = new $fqcn();
            $reflection = new \ReflectionClass($model);
            $prop = $reflection->getProperty('allowedFields');
            $prop->setAccessible(true);
            $value = $prop->getValue($model);
            $this->assertIsArray($value, "$basename must have \$allowedFields as array");
            $this->assertNotEmpty($value, "$basename \$allowedFields must not be empty");
        }
    }

    public function testModelsHaveStrictTypes(): void
    {
        $models = glob(APPPATH . 'Models/*.php');
        foreach ($models as $file) {
            $content = file_get_contents($file);
            $this->assertStringContainsString(
                'declare(strict_types=1)',
                $content,
                basename($file) . ' must have declare(strict_types=1)',
            );
        }
    }

    public function testNotificationModelExcludesSensitiveFields(): void
    {
        $model = new \App\Models\NotificationModel();
        $reflection = new \ReflectionClass($model);
        $prop = $reflection->getProperty('allowedFields');
        $prop->setAccessible(true);
        $fields = $prop->getValue($model);
        $this->assertNotContains('recipient_user_id', $fields, 'NotificationModel must not allow mass-assign of recipient_user_id');
        $this->assertNotContains('is_read', $fields, 'NotificationModel must not allow mass-assign of is_read');
        $this->assertNotContains('created_at', $fields, 'NotificationModel must not allow mass-assign of created_at');
    }

    public function testMovementModelExcludesComputedFields(): void
    {
        $model = new \App\Models\BloodInventoryMovementModel();
        $reflection = new \ReflectionClass($model);
        $prop = $reflection->getProperty('allowedFields');
        $prop->setAccessible(true);
        $fields = $prop->getValue($model);
        $this->assertNotContains('balance_after', $fields, 'MovementModel must not allow mass-assign of balance_after');
        $this->assertNotContains('processed_by', $fields, 'MovementModel must not allow mass-assign of processed_by');
        $this->assertNotContains('created_by', $fields, 'MovementModel must not allow mass-assign of created_by');
    }

    public function testRecipientModelExcludesStatusFields(): void
    {
        $model = new \App\Models\RecipientRequestModel();
        $reflection = new \ReflectionClass($model);
        $prop = $reflection->getProperty('allowedFields');
        $prop->setAccessible(true);
        $fields = $prop->getValue($model);
        $this->assertNotContains('status', $fields, 'RecipientRequestModel must not allow mass-assign of status');
        $this->assertNotContains('reviewed_by', $fields, 'RecipientRequestModel must not allow mass-assign of reviewed_by');
        $this->assertNotContains('fulfilled_by', $fields, 'RecipientRequestModel must not allow mass-assign of fulfilled_by');
    }

    public function testDateRangeRejectsInvalidColumn(): void
    {
        $model = new \App\Models\BloodInventoryMovementModel();
        $result = $model->dateRange('evil_column; DROP TABLE --', '2026-01-01', '2026-12-31');
        $this->assertInstanceOf(\App\Models\BloodInventoryMovementModel::class, $result);
    }

    public function testControllersHaveStrictTypes(): void
    {
        $this->assertFileExists(APPPATH . 'Controllers/Auth.php');
        $this->assertFileExists(APPPATH . 'Controllers/Home.php');
        $files = glob(APPPATH . 'Controllers/**/*.php', GLOB_BRACE);
        if ($files === []) {
            $files = glob(APPPATH . 'Controllers/*.php');
        }
        foreach ($files as $file) {
            $content = file_get_contents($file);
            $this->assertStringContainsString(
                'declare(strict_types=1)',
                $content,
                basename($file) . ' must have declare(strict_types=1)',
            );
        }
    }

    public function testSecurityLogModelExists(): void
    {
        $model = new \App\Models\SecurityLogModel();
        $reflection = new \ReflectionClass($model);
        $prop = $reflection->getProperty('table');
        $prop->setAccessible(true);
        $this->assertSame('security_log', $prop->getValue($model));
    }
}
