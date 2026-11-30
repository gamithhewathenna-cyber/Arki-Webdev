<?php
/**
 * Project page (/project/?p=project-slug). Projects: CMS → Projects.
 * Labels around it (FAQ heading, buttons) and the call to action: CMS → Projects → Projects Page Texts.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
Construction::enforce();

ContentRepository::sync('projects');
$page   = ContentRepository::page('projects');
$global = ContentRepository::page('global');
$slug   = substr(trim((string)($_GET['p'] ?? '')), 0, 220);
$p      = $slug !== '' ? ProjectRepository::detail($slug, Auth::check()) : null; // admins can preview drafts
$site   = Settings::get('site_name', 'ARKI Environments');

if (!$p) {
    http_response_code(404);
    render('layout/page', [
        'pageTitle' => 'Project not found – ' . $site,
        'bodyClass' => 'page-project page-project--missing',
        'global'    => $global, 'sections' => [],
        'content'   => 'projects/not-found', 'contentVars' => [],
    ]);
    exit;
}

render('layout/page', [
    'pageTitle'     => $p['name'] . ' – Projects – ' . $site,
    'bodyClass'     => 'page-project',
    'global'        => $global,
    'sections'      => [],
    'overlayHeader' => true, // white header over the hero photo
    'content'       => 'projects/detail',
    'contentVars'   => ['p' => $p, 'labels' => $page['project_grid']['data'] ?? [], 'cta' => $page['cta'] ?? null],
]);
