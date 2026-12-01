<?php
/**
 * Shared helpers for the Projects screens (admin/projects/*).
 * Reuses the form helpers of the Products screens (p_field, p_input, p_image_upload …).
 */
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === '_lib.php') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/products/_lib.php';

/** Project thumbnail shape on the Projects page (portrait card). */
const PRJ_CROP = ['w' => 870, 'h' => 1000];
/** Project page: wide hero photo at the top. */
const PRJ_HERO_CROP = ['w' => 2400, 'h' => 1100];
/** Project page: the 3 square photos under the wide heading image. */
const PRJ_PHOTO_CROP = ['w' => 1000, 'h' => 1000];
/** Project page facts box – always these five, in this order. */
const PRJ_FACTS = ['client' => 'Client', 'location' => 'Location', 'sector' => 'Sector', 'scope' => 'Scope', 'completed' => 'Completed'];

/** Horizontal menu across the top of every Projects screen. */
function prj_nav(string $active): void
{
    $links = [
        'prj:all' => ['All Projects', 'admin/projects/'],
        'prj:new' => ['+ Add New Project', 'admin/projects/edit.php'],
        'prj:cat' => ['Project Categories', 'admin/projects/categories.php'],
        'prj:page' => ['Projects Page Texts', 'admin/?page=projects'],
    ];
    if (!Auth::can('content')) unset($links['prj:page']); // page texts are website content
    echo '<nav class="adm-topnav" aria-label="Projects menu">';
    foreach ($links as $k => [$label, $href]) {
        $on = $k === $active;
        echo '<a class="adm-topnav__link' . ($on ? ' is-active' : '') . ($k === 'prj:new' ? ' adm-topnav__link--add' : '') . '" href="' . e(url($href)) . '"'
            . ($on ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav>';
}
