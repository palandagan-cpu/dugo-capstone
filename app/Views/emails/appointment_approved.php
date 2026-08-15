<?php declare(strict_types=1) ?>
<?php
$donorName = trim((string) ($appointment['first_name'] ?? '') . ' ' . (string) ($appointment['last_name'] ?? ''));
$scheduledAt = (string) ($appointment['scheduled_at'] ?? '');
?>
<div style="font-family: Arial, sans-serif; color: #2b2b2b; line-height: 1.6;">
    <h2 style="color: #b91c1c; margin-bottom: 12px;">Your DUGO appointment is approved</h2>
    <p>Hello <?= esc($donorName !== '' ? $donorName : 'Donor') ?>,</p>
    <p>Your first-time donor document review has been approved and your appointment is now booked.</p>
    <table cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin: 16px 0;">
        <tr>
            <td><strong>Appointment code</strong></td>
            <td><?= esc((string) ($appointment['appointment_code'] ?? '')) ?></td>
        </tr>
        <tr>
            <td><strong>Schedule</strong></td>
            <td><?= esc($scheduledAt) ?></td>
        </tr>
        <tr>
            <td><strong>Blood drive</strong></td>
            <td><?= esc((string) ($appointment['event_title'] ?? '')) ?></td>
        </tr>
        <tr>
            <td><strong>Location</strong></td>
            <td><?= esc((string) ($appointment['event_location'] ?? '')) ?></td>
        </tr>
    </table>
    <p>Please bring a valid ID and arrive a few minutes before your scheduled time.</p>
    <p style="margin-top: 24px;">Thank you,<br>DUGO Blood Operations</p>
</div>
