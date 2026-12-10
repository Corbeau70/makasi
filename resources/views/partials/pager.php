<?php
// $page, $pages, $path, $query (array de paramètres conservés)
if ($pages > 1):
    $mk = fn(int $p) => $path . '?' . http_build_query(array_filter($query + ['page' => $p], fn($v) => $v !== '' && $v !== null));
    $from = max(1, $page - 2); $to = min($pages, $page + 2);
?>
<nav class="pager" aria-label="Pagination">
  <?php if ($page > 1): ?><a class="pager-btn" href="<?= e($mk($page - 1)) ?>" aria-label="Page précédente"><?= icon('chevron-left') ?></a><?php endif; ?>
  <?php if ($from > 1): ?><a class="pager-btn" href="<?= e($mk(1)) ?>">1</a><?php if ($from > 2): ?><span class="pager-gap">…</span><?php endif; endif; ?>
  <?php for ($i = $from; $i <= $to; $i++): ?><a class="pager-btn <?= $i === $page ? 'is-active' : '' ?>" href="<?= e($mk($i)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?>
  <?php if ($to < $pages): ?><?php if ($to < $pages - 1): ?><span class="pager-gap">…</span><?php endif; ?><a class="pager-btn" href="<?= e($mk($pages)) ?>"><?= $pages ?></a><?php endif; ?>
  <?php if ($page < $pages): ?><a class="pager-btn" href="<?= e($mk($page + 1)) ?>" aria-label="Page suivante"><?= icon('chevron-right') ?></a><?php endif; ?>
</nav>
<?php endif; ?>
