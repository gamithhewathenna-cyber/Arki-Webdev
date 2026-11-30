<?php
/**
 * Newsletter sign-ups ("Get Our Ideas In Your Inbox"). Download as CSV for
 * your email tool; no emails are sent from the website.
 */
declare(strict_types=1);
require __DIR__ . '/_init.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();
    if (($_POST['do'] ?? '') === 'delete') {
        Database::run('DELETE FROM newsletter_subscribers WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        flash('success', 'Subscriber removed.');
    }
    redirect('subscribers.php');
}

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="newsletter-subscribers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // Excel: UTF-8
    fputcsv($out, ['Email', 'Signed up', 'Page']);
    foreach (Database::all('SELECT email, created_at, source FROM newsletter_subscribers ORDER BY created_at DESC') as $r) {
        // a leading = + - @ would be run as a formula by spreadsheet apps
        $safe = static fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : (string)$v;
        fputcsv($out, [$safe($r['email']), $r['created_at'], $safe($r['source'])]);
    }
    exit;
}

try {
    $rows = Database::all('SELECT * FROM newsletter_subscribers ORDER BY created_at DESC LIMIT 1000');
} catch (Throwable $e) {
    $rows = [];
}
admin_header('Newsletter Subscribers', 'subscribers');
?>
<header class="adm-head">
    <div>
        <h1>Newsletter Subscribers</h1>
        <p class="muted"><?= count($rows) ?> sign-up<?= count($rows) === 1 ? '' : 's' ?> from the “Get Our Ideas In Your Inbox” form. No emails are sent from the website – download the list for your email tool.</p>
    </div>
    <?php if ($rows): ?><a class="adm-btn" href="subscribers.php?export=csv">Download CSV</a><?php endif; ?>
</header>

<div class="adm-card adm-card--flush">
    <?php if (!$rows): ?>
    <p class="adm-empty">No sign-ups yet.</p>
    <?php else: ?>
    <table class="adm-table">
        <thead><tr><th>Email</th><th>Signed up</th><th>Page</th><th class="col-actions"></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></td>
                <td class="small"><?= e(date('j M Y, g:i a', strtotime($r['created_at']))) ?></td>
                <td class="small"><?= e((string)$r['source']) ?></td>
                <td class="col-actions">
                    <form method="post" class="adm-inline"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="adm-btn adm-btn--sm adm-btn--danger" type="submit" data-confirm-click="Remove <?= e($r['email']) ?> from the list?">Remove</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
