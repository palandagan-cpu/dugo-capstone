<?php declare(strict_types=1) ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style {csp-style-nonce}>
        body { color: #201a1a; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .meta { color: #6f6262; margin-bottom: 16px; }
        .summary { display: table; margin-bottom: 14px; width: 100%; }
        .summary div { display: table-cell; border: 1px solid #eadede; padding: 8px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #e6dada; padding: 6px 7px; text-align: left; vertical-align: top; }
        th { background: #f8eeee; font-weight: 700; }
    </style>
</head>
<body>
    <h1>DUGO <?= esc((string) $payload['title']) ?> Report</h1>
    <div class="meta">
        Generated <?= esc($generatedAt) ?> by <?= esc($generatedBy) ?>
    </div>
    <div class="summary">
        <?php foreach ($payload['summary'] as $label => $value): ?>
            <div><strong><?= esc((string) $label) ?></strong><br><?= esc((string) $value) ?></div>
        <?php endforeach ?>
    </div>
    <table>
        <thead>
            <tr>
                <?php foreach ($payload['columns'] as $label): ?>
                    <th><?= esc((string) $label) ?></th>
                <?php endforeach ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payload['rows'] as $row): ?>
                <tr>
                    <?php foreach (array_keys($payload['columns']) as $key): ?>
                        <td><?= esc((string) ($row[$key] ?? '')) ?></td>
                    <?php endforeach ?>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</body>
</html>
