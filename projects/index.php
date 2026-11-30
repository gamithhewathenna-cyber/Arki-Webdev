<?php
/**
 * Projects page (/projects/). Texts: CMS → Projects Page · projects: CMS → Projects.
 * Newsletter sign-ups from the band on this page are handled here too.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
Construction::enforce();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['newsletter_form'])) {
    Newsletter::handle('projects'); // always redirects back
}

render_inner_page('projects', 'Projects');
