<?php
/**
 * All projects (Projects page cards). Drag ⋮⋮ to change the order on the website.
 */
declare(strict_types=1);
require __DIR__ . '/_lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $row = Database::one('SELECT name, image FROM projects WHERE id = ?', [$id]);
    if ($row && ($_POST['do'] ?? '') === 'delete') {
        admin_require('delete'); // not for Uploaders
        $files = array_filter([$row['image'], ProjectRepository::details($id)['hero_image'] ?? null]);
        foreach (ProjectRepository::images($id) as $img) $files[] = $img['path'];
        Database::run('DELETE FROM project_products WHERE project_id = ?', [$id]);
        Database::run('DELETE FROM project_images WHERE project_id = ?', [$id]);
        Database::run('DELETE FROM project_details WHERE project_id = ?', [$id]);
        Database::run('DELETE FROM projects WHERE id = ?', [$id]);
        foreach (array_unique($files) as $file) Uploader::deleteIfUnused($file); // only files nothing else uses
        flash('success', 'Project “' . $row['name'] . '” deleted.');
    } elseif ($row && ($_POST['do'] ?? '') === 'toggle') {
        Database::run("UPDATE projects SET status = IF(status = 'published', 'draft', 'published'), updated_at = NOW() WHERE id = ?", [$id]);
        flash('success', 'Project “' . $row['name'] . '” updated.');
    }
    redirect('./' . (!empty($_GET) ? '?' . http_build_query($_GET) : ''));
}

$f = [
    'q'      => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
    'cat'    => (int)($_GET['cat'] ?? 0),
    'status' => isset(ProjectRepository::STATUSES[$_GET['status'] ?? '']) ? (string)$_GET['status'] : '',
];
$filtered = $f['q'] !== '' || $f['cat'] || $f['status'] !== '';
$where = ['1 = 1'];
$args = [];
if ($f['q'] !== '') {
    $where[] = '(p.name LIKE ? OR p.location LIKE ? OR p.eyebrow LIKE ?)';
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
    array_push($args, $like, $like, $like);
}
if ($f['cat']) { $where[] = 'p.category_id = ?'; $args[] = $f['cat']; }
if ($f['status'] !== '') { $where[] = 'p.status = ?'; $args[] = $f['status']; }
$rows = Database::all(
    'SELECT p.*, c.name AS category_name, (SELECT COUNT(*) FROM project_products pp WHERE pp.project_id = p.id) AS product_count
     FROM projects p LEFT JOIN project_categories c ON c.id = p.category_id
     WHERE ' . implode(' AND ', $where) . ' ORDER BY p.sort_order, p.id DESC',
    $args
);
$counts = Database::one("SELECT COUNT(*) AS total, SUM(status = 'published') AS published FROM projects") ?: ['total' => 0, 'published' => 0];
$catOptions = array_column(ProjectRepository::categories(), 'name', 'id');

admin_header('Projects', 'prj:all');
prj_nav('prj:all');
?>
<header class="adm-head">
    <div>
        <h1>Projects</h1>
        <p class="muted"><?= (int)$counts['total'] ?> projects · <?= (int)$counts['published'] ?> published – shown on the <a href="<?= e(url('projects/')) ?>" target="_blank" rel="noopener">Projects page ↗</a></p>
    </div>
    <a class="adm-btn" href="edit.php">+ Add New Project</a>
</header>

<form class="adm-card adm-filters" method="get" action="">
    <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search name or location…" aria-label="Search projects">
    <?= p_select('cat', $catOptions, $f['cat'] ?: '', 'All categories', 'flt_cat') ?>
    <?= p_select('status', ProjectRepository::STATUSES, $f['status'], 'Any status', 'flt_status') ?>
    <button class="adm-btn adm-btn--sm" type="submit">Filter</button>
    <?php if ($filtered): ?><a class="adm-link" href="./">Clear</a><?php endif; ?>
</form>

<div class="adm-card adm-card--flush">
    <div class="adm-card__head"><p class="muted small"><?= $filtered ? 'Clear the filters to drag projects into a new order.' : 'Drag ⋮⋮ to change the order on the website.' ?></p></div>
    <?php if (!$rows): ?>
    <p class="adm-empty"><?= $filtered ? 'No projects match these filters.' : 'No projects yet – <a href="edit.php">add the first one</a>.' ?></p>
    <?php else: ?>
    <div class="adm-table-wrap">
    <table class="adm-table adm-table--products">
        <thead><tr>
            <?php if (!$filtered): ?><th class="col-drag"><span class="sr-only">Order</span></th><?php endif; ?>
            <th class="col-thumb"></th><th>Project</th><th>Location</th><th>Category</th><th class="col-num">Products</th><th>Status</th><th class="col-actions"></th>
        </tr></thead>
        <tbody<?= $filtered ? '' : ' data-sortable data-sortable-save="' . e(url('admin/products/action.php')) . '" data-sortable-table="projects"' ?> data-csrf="<?= e(csrf_token()) ?>">
        <?php foreach ($rows as $r): ?>
            <tr data-sortable-item data-id="<?= (int)$r['id'] ?>" class="<?= $r['status'] !== 'published' ? 'is-off' : '' ?>">
                <?php if (!$filtered): ?><td class="col-drag"><button type="button" class="adm-handle" data-drag-handle title="Drag to reorder" aria-label="Move <?= e($r['name']) ?>">⋮⋮</button></td><?php endif; ?>
                <td class="col-thumb"><?php if ($r['image']): ?><img src="<?= e(upload_url($r['image'])) ?>" alt="" loading="lazy"><?php endif; ?></td>
                <td><a class="adm-strong" href="edit.php?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a>
                    <?php if ($r['eyebrow']): ?><br><span class="muted small"><?= e($r['eyebrow']) ?></span><?php endif; ?></td>
                <td class="small"><?= e((string)$r['location']) ?: '–' ?></td>
                <td class="small"><?= $r['category_name'] ? e($r['category_name']) : '<span class="muted">No category</span>' ?></td>
                <td class="col-num small"><?= (int)$r['product_count'] ?></td>
                <td><span class="adm-pill<?= $r['status'] === 'published' ? ' adm-pill--published' : '' ?>"><?= e(ProjectRepository::STATUSES[$r['status']] ?? $r['status']) ?></span></td>
                <td class="col-actions">
                    <a class="adm-btn adm-btn--sm adm-btn--ghost" href="edit.php?id=<?= (int)$r['id'] ?>">Edit</a>
                    <form method="post" class="adm-inline">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="adm-btn adm-btn--sm adm-btn--ghost" type="submit" name="do" value="toggle"><?= $r['status'] === 'published' ? 'Hide' : 'Publish' ?></button>
<?php if (Auth::can('delete')): /* Uploaders cannot delete */ ?>
                        <button class="adm-btn adm-btn--sm adm-btn--danger" type="submit" name="do" value="delete" data-confirm-click="Delete the project “<?= e($r['name']) ?>”? This can’t be undone.">Delete</button>
<?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
