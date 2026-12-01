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
        'summary'   => HtmlSanitizer::clean(p_str('summary', 100000)) ?: null,   // description (rich text – Word paste)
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

    /* ---- Project page: heading image + title, facts, FAQs ---- */
    $det = ProjectRepository::details($id);
    $hero = $det['hero_image'] ?: null;
    if ($new = p_image_upload('img_hero', PRJ_HERO_CROP, $errors, 'Heading image')) {
        if ($hero) $oldFiles[] = $hero;
        $hero = $new;
    } elseif (!empty($_POST['remove']['hero']) && $hero) {
        $oldFiles[] = $hero;
        $hero = null;
    }
    // Facts box: the five fixed fields, stored as "Label | value" lines (Scope: one item per line → bullet list)
    $factLines = [];
    foreach (PRJ_FACTS as $key => $label) {
        $raw = str_replace(["\r\n", '|'], ["\n", '/'], (string)($_POST['fact'][$key] ?? ''));
        $items = array_values(array_filter(
            array_map(static fn($v) => mb_substr(trim(str_replace(';', ',', $v)), 0, 200), explode("\n", $raw)),
            static fn($v) => $v !== ''
        ));
        if ($items) $factLines[] = $label . ' | ' . ($key === 'scope' ? implode('; ', $items) : implode(' ', $items));
    }
    $faqs = [];
    foreach ((array)($_POST['faqs'] ?? []) as $f) {
        $q = mb_substr(trim((string)($f['q'] ?? '')), 0, 300);
        $a = mb_substr(trim(str_replace("\r\n", "\n", (string)($f['a'] ?? ''))), 0, 3000);
        if ($q !== '') $faqs[] = ['q' => $q, 'a' => $a];
    }
    Database::run(
        'INSERT INTO project_details (project_id, hero_image, hero_title, hero_text, intro, facts, faqs, updated_at) VALUES (?, ?, ?, NULL, NULL, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE hero_image = VALUES(hero_image), hero_title = VALUES(hero_title), hero_text = NULL,
                                 intro = NULL, facts = VALUES(facts), faqs = VALUES(faqs), updated_at = NOW()',
        [$id, $hero, p_str('hero_title', 255) ?: null, $factLines ? implode("\n", $factLines) : null,
         $faqs ? json_encode($faqs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null]
    );

    /* ---- The 3 photos under the heading image (fixed slots 1–3) ---- */
    $current = ProjectRepository::images($id);
    foreach ([1, 2, 3] as $n) {
        $row = $current[$n - 1] ?? null;
        $alt = mb_substr(trim((string)($_POST['photo_alt'][$n] ?? '')), 0, 250);
        if ($new = p_image_upload('photo_' . $n, PRJ_PHOTO_CROP, $errors, 'Photo ' . $n)) {
            if ($row) {
                $oldFiles[] = $row['path'];
                Database::run('UPDATE project_images SET path = ?, alt = ?, sort_order = ? WHERE id = ?', [$new, $alt, $n, $row['id']]);
            } else {
                Database::run('INSERT INTO project_images (project_id, path, alt, sort_order) VALUES (?, ?, ?, ?)', [$id, $new, $alt, $n]);
            }
        } elseif ($row && !empty($_POST['remove']['photo'][$n])) {
            $oldFiles[] = $row['path'];
            Database::run('DELETE FROM project_images WHERE id = ?', [$row['id']]);
        } elseif ($row) {
            Database::run('UPDATE project_images SET alt = ?, sort_order = ? WHERE id = ?', [$alt, $n, $row['id']]);
        }
    }
    foreach (array_slice($current, 3) as $extra) { // older galleries could hold more than 3 photos
        Database::run('DELETE FROM project_images WHERE id = ?', [$extra['id']]);
        $oldFiles[] = $extra['path'];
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
// Description: older plain-text descriptions become paragraphs in the editor
$summary = (string)($p['summary'] ?? '');
$descValue = ($summary !== '' && !preg_match('/<(p|br|ul|ol|h3|h4|strong|em)\b/i', $summary)) ? paragraphs($summary) : $summary;
// Facts: the five fixed fields (Scope items one per line)
$factsVal = array_fill_keys(array_keys(PRJ_FACTS), '');
foreach (ProjectRepository::parseFacts((string)$det['facts']) as [$label, $values]) {
    $key = array_search(mb_strtolower($label), array_map('mb_strtolower', PRJ_FACTS), true);
    if ($key !== false) $factsVal[$key] = implode($key === 'scope' ? "\n" : ' ', $values);
}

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
                <h2>1. Heading</h2>
                <div class="field"><label for="img_hero">Heading image</label>
                    <?= AdminForm::imageInput('img_hero', 'img_hero', PRJ_HERO_CROP, (string)$det['hero_image'], 'remove[hero]', 'Heading image') ?>
                    <p class="help">Wide photo at the top of the page (the header sits on it). Also shown as the large photo above the 3 photos further down. Leave empty to use the card photo.</p><?= AdminForm::imageHelp(PRJ_HERO_CROP) ?></div>
                <div class="field"><label for="f_hero_title">Heading title</label>
                    <?= p_textarea('hero_title', $det['hero_title'], 2, ['max' => 255]) ?>
                    <p class="help">Press Enter for a second line. Leave empty to use the project name.</p></div>
            </section>

            <section class="adm-card">
                <h2>2. Description</h2>
                <div class="field"><label for="f_summary" class="sr-only">Description</label>
                    <?= p_textarea('summary', $descValue, 10, ['rich' => true]) ?>
                    <p class="help">Copy and paste straight from Word – paragraphs, <strong>bold</strong>, <em>italic</em>, lists and headings are kept; fonts and colours are removed so it matches the website. The first paragraph is shown a little darker.</p></div>
            </section>

            <section class="adm-card">
                <h2>3. Project facts <span class="muted small">(box beside the description)</span></h2>
                <div class="adm-grid-2">
                    <?= p_field('Client', p_input('fact[client]', $factsVal['client'], ['id' => 'f_fact_client', 'max' => 200]), '', 'f_fact_client') ?>
                    <?= p_field('Location', p_input('fact[location]', $factsVal['location'], ['id' => 'f_fact_location', 'max' => 200, 'placeholder' => (string)($p['location'] ?? '')]), '', 'f_fact_location') ?>
                    <?= p_field('Sector', p_input('fact[sector]', $factsVal['sector'], ['id' => 'f_fact_sector', 'max' => 200, 'placeholder' => (string)($catOptions[$p['category_id'] ?? 0] ?? 'e.g. Workplace')]), '', 'f_fact_sector') ?>
                    <?= p_field('Completed', p_input('fact[completed]', $factsVal['completed'], ['id' => 'f_fact_completed', 'max' => 200, 'placeholder' => 'e.g. 2025']), '', 'f_fact_completed') ?>
                </div>
                <?= p_field('Scope', p_textarea('fact[scope]', $factsVal['scope'], 4, ['id' => 'f_fact_scope', 'max' => 2000]), 'One item per line – shown as a bullet list (e.g. Space planning, Furniture specification, Installation). Empty facts are not shown.', 'f_fact_scope') ?>
            </section>

            <section class="adm-card">
                <h2>4. Photos <span class="muted small">(the row of 3)</span></h2>
                <div class="adm-photo-slots">
                    <?php foreach ([1, 2, 3] as $n): $ph = $gallery[$n - 1] ?? null; ?>
                    <div class="adm-photo-slot">
                        <label for="photo_<?= $n ?>">Photo <?= $n ?></label>
                        <?= AdminForm::imageInput('photo_' . $n, 'photo_' . $n, PRJ_PHOTO_CROP, (string)($ph['path'] ?? ''), 'remove[photo][' . $n . ']', 'Photo ' . $n) ?>
                        <input type="text" name="photo_alt[<?= $n ?>]" value="<?= e((string)($ph['alt'] ?? '')) ?>" maxlength="250" placeholder="Image description (alt text)" aria-label="Photo <?= $n ?> description">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?= AdminForm::imageHelp(PRJ_PHOTO_CROP) ?>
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
