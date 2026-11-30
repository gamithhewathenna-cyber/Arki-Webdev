<?php
/**
 * Projects page: heading, category tabs, project cards, page numbers.
 * Projects come from CMS → Projects (ProjectRepository). @var array $s
 */
$d = $s['data'];
$perPage = in_array((int)($d['per_page'] ?? 6), [6, 9, 12], true) ? (int)$d['per_page'] : 6;
try {
    $cats = ProjectRepository::usedCategories();
} catch (Throwable $e) {
    return; // projects tables not installed yet
}
$catSlug = is_string($_GET['cat'] ?? null) ? substr(trim($_GET['cat']), 0, 140) : '';
$current = null;
foreach ($cats as $c) {
    if ($c['slug'] === $catSlug) $current = $c;
}
$page = max(1, (int)($_GET['page'] ?? 1));
[$projects, $total] = ProjectRepository::listing($current ? (int)$current['id'] : null, $page, $perPage);
$pages = max(1, (int)ceil($total / $perPage));
if ($page > $pages) {
    $page = $pages;
    [$projects, $total] = ProjectRepository::listing($current ? (int)$current['id'] : null, $page, $perPage);
}
$base = url('projects/');
$link = static function (array $q) use ($base): string {
    $q = array_filter($q, static fn($v) => $v !== '' && $v !== null && $v !== 1);
    return $base . ($q ? '?' . http_build_query($q) : '') . '#projects';
};
$btn = trim((string)($d['button_label'] ?? 'View Products'));
?>
<section class="section section-projects-grid" id="projects" aria-labelledby="projects-title">
    <div class="container">
        <header class="projects-head">
            <?php if (!empty($d['tagline'])): ?><p class="eyebrow eyebrow--sm"><?= e($d['tagline']) ?></p><?php endif; ?>
            <h2 class="heading heading--lg" id="projects-title"><?= e(($d['heading'] ?? '') ?: 'Our Projects') ?></h2>
            <?php if (!empty($d['body'])): ?><div class="prose prose--muted prose--tight projects-head__text"><?= paragraphs($d['body']) ?></div><?php endif; ?>
        </header>

        <?php if ($cats): ?>
        <nav class="project-tabs" aria-label="Project categories">
            <a class="project-tabs__tab<?= $current ? '' : ' is-active' ?>" href="<?= e($link([])) ?>"<?= $current ? '' : ' aria-current="page"' ?>><?= e(($d['all_label'] ?? '') ?: 'All Projects') ?></a>
            <?php foreach ($cats as $c): $on = $current && (int)$current['id'] === (int)$c['id']; ?>
            <a class="project-tabs__tab<?= $on ? ' is-active' : '' ?>" href="<?= e($link(['cat' => $c['slug']])) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>

        <?php if (!$projects): ?>
        <p class="projects-empty">New projects are on their way – check back soon.</p>
        <?php else: ?>
        <ul class="project-grid">
            <?php foreach ($projects as $p):
                $meta = implode(' · ', array_filter([(string)$p['location'], (string)($p['category_name'] ?? '')])); ?>
            <li class="project-tile">
                <div class="project-tile__media"><?= picture((string)$p['image'], (string)(($p['image_alt'] ?? '') ?: $p['name'])) ?></div>
                <div class="project-tile__box">
                    <?php if (!empty($p['eyebrow'])): ?><p class="project-tile__eyebrow"><?= e($p['eyebrow']) ?></p><?php endif; ?>
                    <h3 class="project-tile__name"><?= e($p['name']) ?></h3>
                    <?php if ($meta !== ''): ?><p class="project-tile__meta"><?= e($meta) ?></p><?php endif; ?>
                    <?php if ($btn !== '' && (int)$p['product_count'] > 0): ?>
                    <a class="project-tile__link" href="<?= e(listing_url('store', ['project' => $p['slug']])) ?>"><?= e($btn) ?><span class="sr-only"> – <?= e($p['name']) ?></span></a>
                    <?php endif; ?>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <?php if ($pages > 1):
            $show = array_unique(array_filter([1, 2, $page - 1, $page, $page + 1, $pages - 1, $pages], static fn($n) => $n >= 1 && $n <= $pages));
            sort($show);
            $q = $current ? ['cat' => $current['slug']] : []; ?>
        <nav class="pagination" aria-label="Project pages">
            <?php if ($page > 1): ?><a class="pagination__step" href="<?= e($link($q + ['page' => $page - 1])) ?>" aria-label="Previous page"><?= icon('chevron-left') ?></a>
            <?php else: ?><span class="pagination__step is-disabled" aria-hidden="true"><?= icon('chevron-left') ?></span><?php endif; ?>
            <?php $prev = 0; foreach ($show as $n): ?>
                <?php if ($n - $prev > 1): ?><span class="pagination__gap">....</span><?php endif; ?>
                <?php if ($n === $page): ?><span class="pagination__num is-current" aria-current="page"><?= $n ?></span>
                <?php else: ?><a class="pagination__num" href="<?= e($link($q + ['page' => $n])) ?>"><?= $n ?></a><?php endif; ?>
            <?php $prev = $n; endforeach; ?>
            <?php if ($page < $pages): ?><a class="pagination__step" href="<?= e($link($q + ['page' => $page + 1])) ?>" aria-label="Next page"><?= icon('chevron-right') ?></a>
            <?php else: ?><span class="pagination__step is-disabled" aria-hidden="true"><?= icon('chevron-right') ?></span><?php endif; ?>
        </nav>
        <?php endif; ?>
    </div>
</section>
