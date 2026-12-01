<?php
/**
 * CMS users and roles (Administrator / Content Editor / Uploader).
 * Everyone can change their own password here; only Administrators manage users.
 */
declare(strict_types=1);
require __DIR__ . '/_init.php';

$me = (int)$ADMIN['id'];
$isAdmin = Auth::can('system');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();
    $do = (string)($_POST['do'] ?? '');
    if ($do !== 'password') {
        admin_require('system'); // managing users is for Administrators only
    }
    $admins = static fn() => (int)Database::value("SELECT COUNT(*) FROM admin_users WHERE role = 'admin' AND is_active = 1");

    if ($do === 'password') {
        $row = Database::one('SELECT password_hash FROM admin_users WHERE id = ?', [$me]);
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify((string)($_POST['current_password'] ?? ''), (string)$row['password_hash'])) {
            flash('error', 'Your current password is incorrect.');
        } elseif (strlen($new) < 10) {
            flash('error', 'New password must be at least 10 characters.');
        } elseif ($new !== (string)($_POST['new_password2'] ?? '')) {
            flash('error', 'New passwords do not match.');
        } else {
            Database::run('UPDATE admin_users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
        }
    } elseif ($do === 'add') {
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        $role = isset(Auth::ROLES[$_POST['role'] ?? '']) ? (string)$_POST['role'] : 'editor';
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,60}$/', $u)) {
            flash('error', 'Username must be 3–60 characters (letters, numbers, _ . -).');
        } elseif (strlen($p) < 10) {
            flash('error', 'Password must be at least 10 characters.');
        } elseif (Database::value('SELECT id FROM admin_users WHERE username = ?', [$u])) {
            flash('error', 'That username is already taken.');
        } else {
            Database::run('INSERT INTO admin_users (username, display_name, role, password_hash, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())',
                [$u, $u, $role, password_hash($p, PASSWORD_DEFAULT)]);
            flash('success', 'User “' . $u . '” added as ' . Auth::ROLES[$role] . '.');
        }
    } elseif ($do === 'role') {
        $id = (int)($_POST['id'] ?? 0);
        $role = (string)($_POST['role'] ?? '');
        $row = Database::one('SELECT username, role FROM admin_users WHERE id = ?', [$id]);
        if (!$row || !isset(Auth::ROLES[$role])) {
            flash('error', 'Unknown user or role.');
        } elseif ($id === $me) {
            flash('error', 'You can’t change your own role – ask another Administrator.');
        } elseif ($row['role'] === 'admin' && $role !== 'admin' && $admins() <= 1) {
            flash('error', 'There must always be at least one Administrator.');
        } else {
            Database::run('UPDATE admin_users SET role = ? WHERE id = ?', [$role, $id]);
            flash('success', '“' . $row['username'] . '” is now ' . Auth::ROLES[$role] . '.');
        }
    } elseif ($do === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $row = Database::one('SELECT role FROM admin_users WHERE id = ?', [$id]);
        if ($id === $me) {
            flash('error', 'You cannot delete your own account.');
        } elseif ($row && $row['role'] === 'admin' && $admins() <= 1) {
            flash('error', 'There must always be at least one Administrator.');
        } else {
            Database::run('DELETE FROM admin_users WHERE id = ?', [$id]);
            flash('success', 'User removed.');
        }
    }
    redirect('users.php');
}

$users = $isAdmin ? Database::all('SELECT id, username, role, last_login_at, created_at FROM admin_users ORDER BY username') : [];
admin_header($isAdmin ? 'Users & Roles' : 'My Password', 'users');
?>
<header class="adm-head">
    <div>
        <h1><?= $isAdmin ? 'Users & Roles' : 'My Password' ?></h1>
        <p class="muted"><?= $isAdmin ? 'People who can log in to this CMS, and what each of them may do.' : 'You are signed in as ' . e($ADMIN['username']) . ' (' . e(Auth::ROLES[$ADMIN['role'] ?? ''] ?? 'User') . ').' ?></p>
    </div>
</header>

<?php if ($isAdmin): ?>
<section class="adm-card adm-card--flush">
    <table class="adm-table">
        <thead><tr><th>Username</th><th>Role</th><th>Last login</th><th class="col-actions"></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): $self = (int)$u['id'] === $me; ?>
            <tr>
                <td class="adm-strong"><?= e($u['username']) ?><?= $self ? ' <span class="muted">(you)</span>' : '' ?></td>
                <td>
                    <?php if ($self): ?>
                    <span class="adm-pill adm-pill--role-<?= e($u['role']) ?>"><?= e(Auth::ROLES[$u['role']] ?? $u['role']) ?></span>
                    <?php else: ?>
                    <form method="post" class="adm-inline adm-role-form">
                        <?= csrf_field() ?><input type="hidden" name="do" value="role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <label class="sr-only" for="role_<?= (int)$u['id'] ?>">Role of <?= e($u['username']) ?></label>
                        <select id="role_<?= (int)$u['id'] ?>" name="role">
                            <?php foreach (Auth::ROLES as $k => $l): ?><option value="<?= $k ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                        </select>
                        <button class="adm-btn adm-btn--sm adm-btn--ghost" type="submit">Save</button>
                    </form>
                    <?php endif; ?>
                </td>
                <td class="muted"><?= $u['last_login_at'] ? e(date('j M Y, g:ia', strtotime($u['last_login_at']))) : 'Never' ?></td>
                <td class="col-actions">
                    <?php if (!$self): ?>
                    <form method="post" class="adm-inline">
                        <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="adm-btn adm-btn--sm adm-btn--danger" type="submit" data-confirm-click="Remove <?= e($u['username']) ?>? They will no longer be able to log in.">Remove</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="adm-card">
    <h2>What each role can do</h2>
    <dl class="adm-roles">
        <?php foreach (Auth::ROLES as $k => $l): ?>
        <div><dt><span class="adm-pill adm-pill--role-<?= $k ?>"><?= e($l) ?></span></dt><dd><?= e(Auth::ROLE_INFO[$k]) ?></dd></div>
        <?php endforeach; ?>
    </dl>
</section>
<?php endif; ?>

<div class="adm-grid-2">
    <form method="post" class="adm-card adm-form">
        <?= csrf_field() ?><input type="hidden" name="do" value="password">
        <h2>Change my password</h2>
        <div class="field"><label for="cp">Current password</label><input id="cp" name="current_password" type="password" required autocomplete="current-password"></div>
        <div class="field"><label for="np">New password</label><input id="np" name="new_password" type="password" required minlength="10" autocomplete="new-password"></div>
        <div class="field"><label for="np2">Confirm new password</label><input id="np2" name="new_password2" type="password" required minlength="10" autocomplete="new-password"></div>
        <div class="adm-actions"><button class="adm-btn" type="submit">Change password</button></div>
    </form>

    <?php if ($isAdmin): ?>
    <form method="post" class="adm-card adm-form">
        <?= csrf_field() ?><input type="hidden" name="do" value="add">
        <h2>Add user</h2>
        <div class="field"><label for="nu">Username</label><input id="nu" name="username" required autocomplete="off"></div>
        <div class="field"><label for="npw">Password</label><input id="npw" name="password" type="password" required minlength="10" autocomplete="new-password">
            <p class="help">At least 10 characters. Share it with the person securely – they can change it after logging in.</p></div>
        <div class="field"><label for="nrole">Role</label>
            <select id="nrole" name="role">
                <?php foreach (Auth::ROLES as $k => $l): ?><option value="<?= $k ?>"<?= $k === 'editor' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select></div>
        <div class="adm-actions"><button class="adm-btn" type="submit">Add user</button></div>
    </form>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
