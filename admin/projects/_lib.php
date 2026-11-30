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
/** Project page gallery: repeats one wide photo, then three squares. */
const PRJ_GALLERY_CROP = ['presets' => [
    ['Wide – full row (photos 1, 5, 9 …)', 2000, 700],
    ['Square – row of three', 1000, 1000],
]];

/** Horizontal menu across the top of every Projects screen. */
function prj_nav(string $active): void
{
    $links = [
        'prj:all' => ['All Projects', 'admin/projects/'],
        'prj:new' => ['+ Add New Project', 'admin/projects/edit.php'],
        'prj:cat' => ['Project Categories', 'admin/projects/categories.php'],
        'prj:page' => ['Projects Page Texts', 'admin/?page=projects'],
    ];
    echo '<nav class="adm-topnav" aria-label="Projects menu">';
    foreach ($links as $k => [$label, $href]) {
        $on = $k === $active;
        echo '<a class="adm-topnav__link' . ($on ? ' is-active' : '') . ($k === 'prj:new' ? ' adm-topnav__link--add' : '') . '" href="' . e(url($href)) . '"'
            . ($on ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav>';
}
