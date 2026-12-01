<?php
/**
 * Project categories (the tabs above the projects on the Projects page).
 */
declare(strict_types=1);
require __DIR__ . '/_lib.php';

$self = 'categories.php';
$editId = (int)($_GET['edit'] ?? 0);
$editing = $editId ? Database::one('SELECT * FROM project_categories WHERE id = ?', [$editId]) : null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();
    $errors = [];

    if (($_POST['do'] ?? '') === 'delete') {
        admin_require('delete'); // not for Uploaders
        $id = (int)($_POST['id'] ?? 0);
        $row = Database::one('SELECT name FROM project_categories WHERE id = ?', [$id]);
        if ($row) {
            Database::run('UPDATE projects SET category_id = NULL WHERE category_id = ?', [$id]);
            Database::run('DELETE FROM project_categories WHERE id = ?', [$id]);
        }
        p_done([], $row ? 'Category “' . $row['name'] . '” deleted. Its projects now have no category.' : '', $self);
    }

    $id = (int)($_POST['id'] ?? 0);
    $name = p_str('name', 120);
    if ($name === '') $errors[] = 'Please enter a name.';
    $slugIn = p_str('slug', 140);
    $order = max(0, min(9999, (int)($_POST['sort_order'] ?? 0)));
    if ($errors) p_done($errors, '', $self . ($id ? '?edit=' . $id : ''));

    $slug = ProjectRepository::uniqueSlug('project_categories', $slugIn !== '' ? $slugIn : $name, $id);
    if ($id) {
        Database::run('UPDATE project_categories SET name = ?, slug = ?, sort_order = ?, is_active = ?, updated_at = NOW() WHERE id = ?',
            [$name, $slug, $order, !empty($_POST['is_active']) ? 1 : 0, $id]);
    } else {
        if (!$order) $order = (int)Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM project_categories');
        Database::run('INSERT INTO project_categories (name, slug, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())',
            [$name, $slug, $order, !empty($_POST['is_active']) ? 1 : 0]);
    }
    p_done([], 'Category “' . $name . '” saved.', $self);
}

$cats = ProjectRepository::categories();
admin_header('Project Categories', 'prj:cat');
prj_nav('prj:cat');
?>
<nav class="adm-crumbs"><a href="./">Projects</a> / Categories</nav>
<header class="adm-head">
    <div>
        <h1>Project Categories</h1>
        <p class="muted">Shown as tabs above the projects (e.g. Workplace, Education). Only categories with published projects appear on the website.</p>
    </div>
</header>

<div class="adm-split">
    <form method="post" class="adm-card adm-form" action="<?= e($self . ($editing ? '?edit=' . (int)$editing['id'] : '')) ?>">
        <?= csrf_field() ?>
        <h2><?= $editing ? 'Edit category' : 'Add category' ?></h2>
        <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
        <?= p_field('Name', p_input('name', $editing['name'] ?? '', ['max' => 120, 'required' => true]), '', 'f_name', true) ?>
        <?= p_field('Web name', p_input('slug', $editing['slug'] ?? '', ['max' => 140, 'placeholder' => 'Created from the name']), 'Used in the address of the tab. Leave blank to create it from the name.', 'f_slug') ?>
        <?= p_field('Order', p_input('sort_order', $editing['sort_order'] ?? '', ['type' => 'number', 'placeholder' => 'Last']), 'Lower numbers come first.', 'f_sort_order') ?>
        <div class="field"><?= p_check('is_active', 'Active (shown as a tab on the website)', (bool)($editing['is_active'] ?? true)) ?></div>
        <div class="adm-actions">
            <button class="adm-btn" type="submit"><?= $editing ? 'Save changes' : 'Add category' ?></button>
            <?php if ($editing): ?><a class="adm-link" href="<?= e($self) ?>">Cancel</a><?php endif; ?>
        </div>
    </form>

    <div class="adm-card adm-card--flush">
        <?php if (!$cats): ?>
        <p class="adm-empty">No categories yet.</p>
        <?php else: ?>
        <table class="adm-table">
            <thead><tr><th>Category</th><th class="col-num">Order</th><th class="col-num">Projects</th><th class="col-status">Status</th><th class="col-actions"></th></tr></thead>
            <tbody>
            <?php foreach ($cats as $c): ?>
                <tr class="<?= $c['is_active'] ? '' : 'is-off' ?>">
                    <td><a class="adm-strong" href="<?= e($self . '?edit=' . (int)$c['id']) ?>"><?= e($c['name']) ?></a> <span class="muted small"><?= e($c['slug']) ?></span></td>
                    <td class="col-num"><?= (int)$c['sort_order'] ?></td>
                    <td class="col-num"><a href="./?cat=<?= (int)$c['id'] ?>"><?= (int)$c['project_count'] ?></a></td>
                    <td class="col-status"><span class="adm-pill<?= $c['is_active'] ? ' adm-pill--published' : '' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td class="col-actions">
                        <a class="adm-btn adm-btn--sm adm-btn--ghost" href="<?= e($self . '?edit=' . (int)$c['id']) ?>">Edit</a>
<?php if (Auth::can('delete')): /* Uploaders cannot delete */ ?>
                        <form method="post" action="<?= e($self) ?>" class="adm-inline">
                            <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button class="adm-btn adm-btn--sm adm-btn--danger" type="submit" data-confirm-click="Delete the category “<?= e($c['name']) ?>”? Its projects stay, without a category.">Delete</button>
                        </form>
<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php admin_footer(); ?>
