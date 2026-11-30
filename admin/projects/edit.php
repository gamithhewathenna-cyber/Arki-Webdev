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
    $oldFiles = $oldImage ? [$oldImage] : [];

    /* ---- Project page: hero, intro, facts, FAQs ---- */
    $det = ProjectRepository::details($id);
    $hero = $det['hero_image'] ?: null;
    if ($new = p_image_upload('img_hero', PRJ_HERO_CROP, $errors, 'Project page photo')) {
        if ($hero) $oldFiles[] = $hero;
        $hero = $new;
    } elseif (!empty($_POST['remove']['hero']) && $hero) {
        $oldFiles[] = $hero;
        $hero = null;
    }
    $faqs = [];
    foreach ((array)($_POST['faqs'] ?? []) as $f) {
        $q = mb_substr(trim((string)($f['q'] ?? '')), 0, 300);
        $a = mb_substr(trim(str_replace("\r\n", "\n", (string)($f['a'] ?? ''))), 0, 3000);
        if ($q !== '') $faqs[] = ['q' => $q, 'a' => $a];
    }
    Database::run(
        'INSERT INTO project_details (project_id, hero_image, hero_title, hero_text, intro, facts, faqs, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE hero_image = VALUES(hero_image), hero_title = VALUES(hero_title), hero_text = VALUES(hero_text),
                                 intro = VALUES(intro), facts = VALUES(facts), faqs = VALUES(faqs), updated_at = NOW()',
        [$id, $hero, p_str('hero_title', 255) ?: null, p_str('hero_text', 1000) ?: null, p_str('intro', 2000) ?: null,
         p_str('facts', 4000) ?: null, $faqs ? json_encode($faqs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null]
    );

    /* ---- Project page gallery: order, alt text, replace, delete, add ---- */
    $existing = array_column(ProjectRepository::images($id), 'path', 'id');
    $order = 0;
    foreach ((array)($_POST['gallery'] ?? []) as $gid => $g) {
        $gid = (int)$gid;
        if (!isset($existing[$gid])) continue;
        if (!empty($g['delete'])) {
            Database::run('DELETE FROM project_images WHERE id = ? AND project_id = ?', [$gid, $id]);
            $oldFiles[] = $existing[$gid];
            continue;
        }
        $path = $existing[$gid];
        if ($new = p_image_upload('gallery_replace_' . $gid, PRJ_GALLERY_CROP, $errors, 'Gallery photo')) {
            $oldFiles[] = $path;
            $path = $new;
        }
        Database::run('UPDATE project_images SET path = ?, alt = ?, sort_order = ? WHERE id = ? AND project_id = ?',
            [$path, mb_substr(trim((string)($g['alt'] ?? '')), 0, 250), ++$order, $gid, $id]);
    }
    foreach ($_FILES as $field => $file) {
        if (str_starts_with((string)$field, 'gallery_new_') && ($path = p_image_upload((string)$field, PRJ_GALLERY_CROP, $errors, 'New gallery photo'))) {
            Database::run('INSERT INTO project_images (project_id, path, alt, sort_order) VALUES (?, ?, ?, ?)', [$id, $path, '', ++$order]);
        }
    }
    foreach ($oldFiles as $old) Uploader::deleteIfUnused($old);
    if ($errors) p_done($errors, 'Project “' . $name . '” saved – see the messages above.', 'edit.php?id=' . $id);
    p_done([], 'Project “' . $name . '” saved.', 'edit.php?id=' . $id);
}

$p ??= ['name' => '', 'slug' => '', 'eyebrow' => '', 'location' => '', 'category_id' => null, 'image' => '', 'image_alt' => '', 'summary' => '', 'status' => 'published', 'sort_order' => ''];
$chosen = $id ? Database::all(
    'SELECT pr.id, pr.name, pr.sku FROM project_products pp JOIN products pr ON pr.id = pp.product_id WHERE pp.project_id = ? ORDER BY pp.sort_order', [$id]
) : [];
$catOptions = array_column(ProjectRepository::categories(), 'name', 'id');
$det = $id ? ProjectRepository::details($id) : ProjectRepository::details(0);
$gallery = $id ? ProjectRepository::images($id) : [];
$faqRows = ProjectRepository::faqs((string)$det['faqs']);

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

            <h2 class="adm-group-title">Project page <span class="muted small">– opened from the card (“View Project”)</span></h2>

            <section class="adm-card">
                <h2>Top of the page</h2>
                <div class="field"><label for="img_hero">Wide photo</label>
                    <?= AdminForm::imageInput('img_hero', 'img_hero', PRJ_HERO_CROP, (string)$det['hero_image'], 'remove[hero]', 'Project page photo') ?>
                    <p class="help">Full-width photo behind the title (the header sits on top of it). Leave empty to use the card photo.</p><?= AdminForm::imageHelp(PRJ_HERO_CROP) ?></div>
                <div class="field"><label for="f_hero_title">Title (H1)</label>
                    <?= p_textarea('hero_title', $det['hero_title'], 2, ['max' => 255]) ?>
                    <p class="help">Press Enter for a second line. Leave empty to use the project name.</p></div>
                <?= p_field('Text under the title', p_textarea('hero_text', $det['hero_text'], 2, ['max' => 1000]), 'One or two short sentences.', 'f_hero_text') ?>
            </section>

            <section class="adm-card">
                <h2>About the project</h2>
                <?= p_field('Introduction (shown in bold)', p_textarea('intro', $det['intro'], 3, ['max' => 2000]), 'The first, darker paragraph.', 'f_intro') ?>
                <?= p_field('Description', p_textarea('summary', $p['summary'], 7, ['max' => 5000]), 'Leave a blank line between paragraphs.', 'f_summary') ?>
                <div class="field"><label for="f_facts">Project facts (box on the right)</label>
                    <?= p_textarea('facts', $det['facts'], 6, ['max' => 4000]) ?>
                    <p class="help">One fact per line:  <strong>Label | value</strong>  e.g.  <em>Location | Melbourne, VIC</em>. Separate several values with ; to show a bullet list, e.g.  <em>Scope | Space planning; Furniture; Installation</em></p></div>
            </section>

            <section class="adm-card">
                <h2>Photo gallery <span class="muted">(<?= count($gallery) ?>)</span></h2>
                <p class="help adm-card__intro">Shown as one wide photo, then three squares – repeating. Crop photos 1, 5, 9 … as <strong>Wide</strong> and the others as <strong>Square</strong>. Drag ⋮⋮ to reorder.</p>
                <ul class="adm-gallery" data-sortable="grid">
                    <?php foreach ($gallery as $g): ?>
                    <li class="adm-gallery__item" data-sortable-item>
                        <button type="button" class="adm-handle" data-drag-handle title="Drag to reorder" aria-label="Move photo">⋮⋮</button>
                        <input type="hidden" name="gallery[<?= (int)$g['id'] ?>][keep]" value="1">
                        <?= AdminForm::imageInput('gallery_replace_' . (int)$g['id'], 'grep_' . (int)$g['id'], PRJ_GALLERY_CROP, $g['path'], null, 'Gallery photo') ?>
                        <input type="text" name="gallery[<?= (int)$g['id'] ?>][alt]" value="<?= e((string)$g['alt']) ?>" placeholder="Image description (alt text)" aria-label="Image description">
                        <label class="check check--danger"><input type="checkbox" name="gallery[<?= (int)$g['id'] ?>][delete]" value="1"> Delete</label>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <div data-repeater>
                    <ul class="adm-gallery adm-gallery--new" data-repeater-list></ul>
                    <template data-repeater-template>
                        <li class="adm-gallery__item is-new" data-repeater-row>
                            <?= AdminForm::imageInput('gallery_new___KEY__', 'gnew___KEY__', PRJ_GALLERY_CROP, '', null, 'Gallery photo') ?>
                            <button type="button" class="adm-link" data-repeater-remove>Remove</button>
                        </li>
                    </template>
                    <button type="button" class="adm-btn adm-btn--sm adm-btn--ghost" data-repeater-add data-repeater-pick>+ Add photo</button>
                </div>
                <?= AdminForm::imageHelp(PRJ_GALLERY_CROP) ?>
            </section>

            <section class="adm-card">
                <h2>FAQs</h2>
                <p class="help adm-card__intro">Questions and answers at the bottom of the project page. The first one is shown open. Leave empty to hide the FAQ section.</p>
                <div data-repeater>
                    <ul class="rep" data-repeater-list>
                        <?php foreach ($faqRows as $k => $f): ?>
                        <li class="rep__row rep__row--stack" data-repeater-row>
                            <input type="text" name="faqs[<?= (int)$k ?>][q]" value="<?= e($f['q']) ?>" maxlength="300" placeholder="Question" aria-label="Question">
                            <textarea name="faqs[<?= (int)$k ?>][a]" rows="3" maxlength="3000" placeholder="Answer" aria-label="Answer"><?= e($f['a']) ?></textarea>
                            <button type="button" class="adm-link" data-repeater-remove>Remove</button>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <template data-repeater-template>
                        <li class="rep__row rep__row--stack" data-repeater-row>
                            <input type="text" name="faqs[__KEY__][q]" maxlength="300" placeholder="Question" aria-label="Question">
                            <textarea name="faqs[__KEY__][a]" rows="3" maxlength="3000" placeholder="Answer" aria-label="Answer"></textarea>
                            <button type="button" class="adm-link" data-repeater-remove>Remove</button>
                        </li>
                    </template>
                    <button type="button" class="adm-btn adm-btn--sm adm-btn--ghost" data-repeater-add>+ Add question</button>
                </div>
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
                <p class="small"><a href="<?= e(ProjectRepository::url($p['slug'])) ?>" target="_blank" rel="noopener">Project page ↗</a></p>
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
