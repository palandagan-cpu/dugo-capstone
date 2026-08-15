<?php declare(strict_types=1) ?>
<?php
$request = is_array($request ?? null) ? $request : [];
$statusLabel = (string) ($statusLabel ?? "Updated");
$status = (string) ($status ?? '');
$releaseMethod = (string) ($request["release_method"] ?? "pickup");
$approvedMessage = $releaseMethod === "delivery"
    ? "has been <strong>approved</strong>. Red Cross staff will coordinate the delivery details with you or the receiving hospital."
    : "has been <strong>approved</strong>. Please coordinate with your hospital for the blood pickup schedule.";
$message = match ($status) {
    'approved' => $approvedMessage,
    'rejected' => 'has been <strong>rejected</strong>.',
    'cancelled' => 'has been <strong>cancelled</strong>.',
    'insufficient_stock' => 'could not be approved due to <strong>insufficient blood inventory</strong>. We recommend submitting a new request once stock becomes available.',
    'under_review' => 'is now <strong>under review</strong>.',
    default => 'is now <strong>' . esc($statusLabel) . '</strong>.',
};
?>
<p>Hello <?= esc((string) ($request["requester_name"] ?? "Requester")) ?>,</p>

<p>Your DUGO blood request <strong><?= esc((string) ($request["request_code"] ?? "")) ?></strong> <?= $message ?></p>

<p>
    Patient: <?= esc((string) ($request["patient_name"] ?? "")) ?><br>
    Blood requested: <?= esc((string) ($request["units_needed"] ?? "")) ?> unit(s) of <?= esc((string) ($request["blood_type"] ?? "")) ?> <?= esc((string) ($request["blood_component"] ?? "")) ?><br>
    Release method: <?= esc($releaseMethod === "delivery" ? "For delivery" : "Ready for pickup") ?>
</p>

<?php if ((string) ($request["remarks"] ?? "") !== ""): ?>
    <p>Remarks: <?= esc((string) $request["remarks"]) ?></p>
<?php endif; ?>

<p>For urgent coordination, please contact the Philippine Red Cross Camarines Sur Chapter directly.</p>
