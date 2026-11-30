<?php
/**
 * Add / edit a project: card texts, thumbnail (mandatory crop), category,
 * status, linked products and a summary for the future project detail page.
 */
declare(strict_types=1);
require __DIR__ . '/_lib.php';

$id = (int)($_GET['id'] ?? 0);
$p = $id ? Database::one('SELECT * FROM projects WHERE id = ?', [$id]) : null;
if ($id && !$p) {
    http_response_code(404);
    exit('Project not found.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();
    $errors = [];
    $name = p_str('name', 200);
    if ($name === '') $errors[] = 'Please enter the project name.';
    $catId = (int)($_POST['category_id'] ?? 0);
    if ($catId && !Database::value('SELECT id FROM project_categories WHERE id = ?', [$catId])) $catId = 0;
    $status = isset(ProjectRepository::STATUSES[$_POST['status'] ?? '']) ? (string)$_POST['status'] : 'published';

    $image = $p['image'] ?? null;
    $oldImage = null;
    if ($new = p_image_upload('img_project', PRJ_CROP, $errors, 'Thumbnail')) {
        $oldImage = $image;
        $image = $new;
    } elseif (!empty($_POST['remove']['image']) && $image) {
        $oldImage = $image;
        $image = null;
    }
    $back = 'edit.php' . ($id ? '?id=' . $id : '');
    if ($errors) {
        if ($image !== ($p['image'] ?? null) && $image) Uploader::deleteIfUnused($image); // don't keep a stray upload
        p_done($errors, '', $back);
    }

    $slugIn = p_str('slug', 200);
    $data = [
        'name'      => $name,
        'slug'      => ProjectRepository::uniqueSlug('projects', $slugIn !== '' ? $slugIn : $name, $id),
        'eyebrow'   => p_str('eyebrow', 150) ?: null,
        'location'  => p_str('location', 150) ?: null,
        'category'  => $catId ?: null,
        'image'     => $image,
        'image_alt' => p_str('image_alt', 255) ?: null,
        'summary'   => p_str('summary', 5000) ?: null,
        'status'    => $status,
        'order'     => max(0, min(99999, (int)($_POST['sort_order'] ?? 0))),
    ];
    if ($id) {
        Database::run(
            'UPDATE projects SET name = ?, slug = ?, eyebrow = ?, location = ?, category_id = ?, image = ?, image_alt = ?, summary = ?, status = ?, sort_order = ?, updated_at = NOW() WHERE id = ?',
            [...array_values($data), $id]
        );
    } else {
        if (!$data['order']) $data['order'] = (int)Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM projects');
        Database::run(
            'INSERT INTO projects (name, slug, eyebrow, location, category_id, image, image_alt, summary, status, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
            array_values($data)
        );
        $id = Database::lastId();
    }
    ProjectRepository::setProducts($id, (array)($_POST['products'] ?? []));
    if ($oldImage) Uploader::deleteIfUnused($oldImage);
    p_done([], 'Project “' . $name . '” saved.', 'edit.php?id=' . $id);
}

$p ??= ['name' => '', 'slug' => '', 'eyebrow' => '', 'location' => '', 'category_id' => null, 'image' => '', 'image_alt' => '', 'summary' => '', 'status' => 'published', 'sort_order' => ''];
$chosen = $id ? Database::all(
    'SELECT pr.id, pr.name, pr.sku FROM project_products pp JOIN products pr ON pr.id = pp.product_id WHERE pp.project_id = ? ORDER BY pp.sort_order', [$id]
) : [];
$catOptions = array_column(ProjectRepository::categories(), 'name', 'id');

admin_header($id ? $p['name'] : 'Add New Project', $id ? 'prj:all' : 'prj:new');
prj_nav($id ? 'prj:all' : 'prj:new');
?>
<nav class="adm-crumbs"><a href="./">Projects</a> / <?= $id ? e($p['name']) : 'Add new' ?></nav>
<header class="adm-head">
    <div>
        <h1><?= $id ? e($p['name']) : 'Add New Project' ?></h1>
        <p class="muted">Shown as a card on the <a href="<?= e(url('projects/')) ?>" target="_blank" rel="noopener">Projects page ↗</a></p>
    </div>
</header>

<form method="post" enctype="multipart/form-data" class="adm-form">
    <?= csrf_field() ?>
    <div class="adm-split adm-split--wide">
        <div>
            <section class="adm-card">
                <h2>Project card</h2>
                <?= p_field('Project name', p_input('name', $p['name'], ['max' => 200, 'required' => true]), 'e.g. XYZ Headquarters', 'f_name', true) ?>
                <div class="adm-grid-2">
                    <?= p_field('Small gold line (optional)', p_input('eyebrow', $p['eyebrow'], ['max' => 150]), 'Shown above the name, e.g. the client or type of fit-out.', 'f_eyebrow') ?>
                    <?= p_field('Location', p_input('location', $p['location'], ['max' => 150]), 'e.g. Melbourne, VIC', 'f_location') ?>
                </div>
                <div class="field"><label for="f_category_id">Category</label>
                    <?= p_select('category_id', $catOptions, $p['category_id'] ?? '', '— No category —') ?>
                    <p class="help">Shown after the location (Melbourne, VIC · <em>Workplace</em>) and used for the tabs. <a href="categories.php">Manage categories</a></p></div>
                <?= p_field('Web name', p_input('slug', $p['slug'], ['max' => 200, 'placeholder' => 'Created from the name']), 'Used in links. Leave blank to create it from the name.', 'f_slug') ?>
            </section>

            <section class="adm-card">
                <h2>Thumbnail</h2>
                <div class="field"><label for="img_project">Project photo</label>
                    <?= AdminForm::imageInput('img_project', 'img_project', PRJ_CROP, (string)($p['image'] ?? ''), 'remove[image]', 'Project photo') ?><?= AdminForm::imageHelp(PRJ_CROP) ?></div>
                <?= p_field('Image description (alt text)', p_input('image_alt', $p['image_alt'], ['max' => 255]), 'Describe the photo for screen readers, e.g. Open-plan office with lounge seating.', 'f_image_alt') ?>
            </section>

            <section class="adm-card">
                <h2>Products used in this project</h2>
                <div class="field">
                    <label for="project-add">Add a product</label>
                    <select id="project-add" data-related-add>
                        <option value="">Choose a product…</option>
                        <?php foreach (ProductRepository::adminOptions() as $rid => $rl): ?><option value="<?= (int)$rid ?>"><?= e($rl) ?></option><?php endforeach; ?>
                    </select>
                    <ul class="rep rep--compact" data-sortable data-related-list data-field-name="products[]">
                        <?php foreach ($chosen as $c): ?>
                        <li class="rep__row" data-sortable-item data-repeater-row><button type="button" class="adm-handle" data-drag-handle title="Drag to reorder" aria-label="Move">⋮⋮</button>
                            <input type="hidden" name="products[]" value="<?= (int)$c['id'] ?>"><span class="rep__label"><?= e($c['name']) ?> <span class="muted">(<?= e($c['sku']) ?>)</span></span>
                            <button type="button" class="adm-icon adm-icon--danger" data-repeater-remove aria-label="Remove">✕</button></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="help">The card’s “View Products” link opens these products in the Store. With no products, the link is hidden. Unpublished products are never shown.</p>
                </div>
            </section>

            <section class="adm-card">
                <h2>Project description <span class="muted small">(for the project page – coming in phase 2)</span></h2>
                <div class="field"><label for="f_summary" class="sr-only">Project description</label>
                    <?= p_textarea('summary', $p['summary'], 6, ['max' => 5000]) ?>
                    <p class="help">Not shown on the website yet – it will be used on the individual project pages.</p></div>
            </section>
        </div>

        <div>
            <section class="adm-card">
                <h2>Publishing</h2>
                <div class="field"><label for="f_status">Status</label><?= p_select('status', ProjectRepository::STATUSES, $p['status'], '') ?></div>
                <?= p_field('Order', p_input('sort_order', $p['sort_order'], ['type' => 'number', 'placeholder' => 'Last']), 'Lower numbers come first. You can also drag projects in the list.', 'f_sort_order') ?>
            </section>
            <?php if ($id && $p['status'] === 'published'): ?>
            <section class="adm-card">
                <h2>On the website</h2>
                <p class="small"><a href="<?= e(url('projects/')) ?>" target="_blank" rel="noopener">Projects page ↗</a></p>
                <?php if ($chosen): ?><p class="small"><a href="<?= e(listing_url('store', ['project' => $p['slug']])) ?>" target="_blank" rel="noopener">This project’s products ↗</a></p><?php endif; ?>
            </section>
            <?php endif; ?>
        </div>
    </div>
    <div class="adm-actions adm-actions--sticky">
        <button class="adm-btn" type="submit"><?= $id ? 'Save project' : 'Add project' ?></button>
        <a class="adm-link" href="./">Back to projects</a>
    </div>
</form>
<?php admin_footer(); ?>
