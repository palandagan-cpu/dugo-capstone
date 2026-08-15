<?php

declare(strict_types=1);

use App\Services\OrganizationService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class OrganizationServiceTest extends CIUnitTestCase
{
    public function testEmptyStatsReturnsCorrectStructure(): void
    {
        $service = new OrganizationService();
        $emptyStats = $service->emptyStats();

        $this->assertIsArray($emptyStats);
        $this->assertSame(0, $emptyStats['totalEvents']);
        $this->assertSame(0, $emptyStats['upcomingEvents']);
        $this->assertSame(0, $emptyStats['completedEvents']);
        $this->assertSame(0, $emptyStats['totalDrives']);
        $this->assertSame(0, $emptyStats['thisYearDrives']);
        $this->assertSame(0, $emptyStats['totalAppointments']);
        $this->assertSame(0, $emptyStats['checkedInDonors']);
        $this->assertSame(0, $emptyStats['appointmentDonations']);
        $this->assertSame(0, $emptyStats['walkInDonations']);
        $this->assertSame(0, $emptyStats['manualDonations']);
        $this->assertSame(0, $emptyStats['eventLinkedDonations']);
        $this->assertSame(0, $emptyStats['pendingTestingDonations']);
        $this->assertSame(0, $emptyStats['availableDonations']);
        $this->assertSame(0, $emptyStats['rejectedDonations']);
        $this->assertSame(0, $emptyStats['discardedDonations']);
        $this->assertSame(0, $emptyStats['completedDonations']);
        $this->assertSame(0, $emptyStats['activeDrives']);
        $this->assertSame([], $emptyStats['statusCounts']);
    }
}
