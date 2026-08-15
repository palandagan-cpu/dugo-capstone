<div class="card border border-light-subtle shadow-sm rounded-4 overflow-hidden bg-white mb-4">
    <div class="card-header bg-white border-bottom px-4 py-3">
        <h5 class="fw-bold text-dark mb-1"><?= esc($title) ?></h5>
        <p class="text-secondary small mb-0">Filtered live data. Exports from the page actions use this same dataset.</p>
    </div>

    <?php if ($counts !== []): ?>
        <div class="px-4 py-2 border-bottom bg-light bg-opacity-10">
            <?php foreach ($counts as $label => $items): ?>
                <div class="py-1">
                    <span class="text-xs fw-bold text-uppercase text-secondary me-2"><?= esc((string) $label) ?>:</span>
                    <?php if ($items === []): ?>
                        <span class="text-secondary small">No matching records</span>
                    <?php else: ?>
                        <?php foreach ($items as $itemLabel => $value): ?>
                            <span class="badge rounded-pill text-bg-light border me-1 mb-1">
                                <?= esc(format_label((string) $itemLabel)) ?>: <?= esc((string) $value) ?>
                            </span>
                        <?php endforeach ?>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <?php $rows = is_array($pager) ? $pager['items'] : $payload['rows']; ?>
    <div class="table-responsive">
        <table class="table report-table align-middle mb-0">
            <thead>
                <tr class="border-bottom border-light-subtle bg-light text-muted small text-uppercase">
                    <?php 
                    $colKeys = array_keys($payload['columns']);
                    $firstKey = reset($colKeys);
                    $lastKey = end($colKeys);
                    foreach ($payload['columns'] as $key => $label): 
                        $class = 'fw-semibold py-3';
                        if ($key === $firstKey) {
                            $class .= ' ps-4';
                        }
                        if ($key === $lastKey) {
                            $class .= ' pe-4';
                        }
                    ?>
                        <th class="<?= $class ?>"><?= esc((string) $label) ?></th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="<?= esc((string) count($payload['columns'])) ?>" class="text-center text-secondary py-5">
                            No records match the selected filters.
                        </td>
                    </tr>
                <?php endif ?>
                <?php foreach ($rows as $row): ?>
                    <tr class="border-bottom border-light-subtle">
                        <?php foreach ($colKeys as $key): 
                            $class = 'text-secondary small py-3';
                            if ($key === $firstKey) {
                                $class .= ' ps-4 fw-bold text-dark';
                            }
                            if ($key === $lastKey) {
                                $class .= ' pe-4';
                            }
                        ?>
                            <td class="<?= $class ?>"><?= esc(format_label((string) ($row[$key] ?? ''), $key)) ?></td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <?php if (is_array($pager) && (int) $pager['totalPages'] > 1): ?>
        <?php
        $currentPage = (int) $pager['page'];
        $totalPages = (int) $pager['totalPages'];
        ?>
        <div class="card-footer bg-light bg-opacity-50 border-top d-flex align-items-center justify-content-end py-3 px-4">
            <nav aria-label="Report pagination">
                <ul class="pagination pagination-sm justify-content-end mb-0">
                    <li class="page-item <?= $currentPage === 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $currentPage === 1 ? '#' : esc($pageLink($pageKey, $currentPage - 1)) ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>

                    <?php foreach (folded_pages($currentPage, $totalPages) as $page): ?>
                        <?php if ($page === null): ?>
                            <li class="page-item disabled">
                                <span class="page-link">&hellip;</span>
                            </li>
                        <?php else: ?>
                            <li class="page-item <?= $page === $currentPage ? 'active' : '' ?>">
                                <a class="page-link" href="<?= esc($pageLink($pageKey, $page)) ?>"><?= esc((string) $page) ?></a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <li class="page-item <?= $currentPage === $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $currentPage === $totalPages ? '#' : esc($pageLink($pageKey, $currentPage + 1)) ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif ?>
</div>
