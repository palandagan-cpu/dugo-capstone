<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class InventoryHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        helper('inventory');
    }

    public function testInventoryStatusUsesCriticalBeforeLow(): void
    {
        $this->assertSame('Critical', inventory_status(5, 10, 5));
        $this->assertSame('Low', inventory_status(8, 10, 5));
        $this->assertSame('OK', inventory_status(11, 10, 5));
    }

    public function testInventoryCapacityPercentIsCapped(): void
    {
        $this->assertSame(0, inventory_capacity_percent(10, 0));
        $this->assertSame(50, inventory_capacity_percent(70, 140));
        $this->assertSame(100, inventory_capacity_percent(160, 140));
    }
}
