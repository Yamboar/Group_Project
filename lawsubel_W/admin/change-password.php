<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/AdminModel.php';

$adminModel = new AdminModel();
$admin      = $adminModel->getById((int)$_SESSION['admin_id']);
$errors     = [];
$forceChange = !empty($_SESSION['must_change_password']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!$admin || !password_verify($current, $admin['password_hash'])) {
        $errors['current_password'] = 'Your current password is incorrect.';
    }
    if (strlen($new) < 12 || !preg_match('/[A-Z]/', $new) || !preg_match('/[a-z]/', $new) || !preg_match('/\d/', $new)) {
        $errors['new_password'] = 'Use at least 12 characters with upper-case, lower-case and numeric characters.';
    }
    if ($new !== $confirm) {
        $errors['confirm_password'] = 'The new passwords do not match.';
    }
    if (!$errors && password_verify($new, $admin['password_hash'])) {
        $errors['new_password'] = 'Choose a password different from your current one.';
    }

    if (empty($errors)) {
        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $adminModel->updatePasswordAndClearFlag((int)$admin['id'], $hash);
        $_SESSION['must_change_password'] = 0;
        setFlash('success', 'Your password has been updated successfully.');
        redirect(BASE_URL . '/admin/');
    }
}

$adminPageTitle = 'Change Password';
$adminSection   = 'password';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Change Password</h2>
</div>

<div class="admin-card" style="max-width:560px;">
    <?php if ($forceChange): ?>
    <div class="alert alert--info" role="status">
        <i class="fas fa-shield-alt" aria-hidden="true"></i>
        For security, please replace the temporary password before continuing.
    </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo appUrl('admin/change-password.php'); ?>" class="admin-form" autocomplete="off">
        <?php echo csrfField(); ?>

        <div class="form-group">
            <label for="current_password" class="form-label">Current Password</label>
            <input type="password" id="current_password" name="current_password" class="form-control<?php echo isset($errors['current_password']) ? ' input--error' : ''; ?>" required autocomplete="current-password">
            <?php if (isset($errors['current_password'])): ?><div class="form-error"><?php echo e($errors['current_password']); ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="new_password" class="form-label">New Password</label>
            <input type="password" id="new_password" name="new_password" class="form-control<?php echo isset($errors['new_password']) ? ' input--error' : ''; ?>" required minlength="12" autocomplete="new-password">
            <div class="form-hint">At least 12 characters, including upper-case, lower-case and a number.</div>
            <?php if (isset($errors['new_password'])): ?><div class="form-error"><?php echo e($errors['new_password']); ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="confirm_password" class="form-label">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control<?php echo isset($errors['confirm_password']) ? ' input--error' : ''; ?>" required minlength="12" autocomplete="new-password">
            <?php if (isset($errors['confirm_password'])): ?><div class="form-error"><?php echo e($errors['confirm_password']); ?></div><?php endif; ?>
        </div>

        <div style="display:flex; gap:0.75rem; margin-top:1rem;">
            <button type="submit" class="btn btn--primary"><i class="fas fa-key" aria-hidden="true"></i> Update Password</button>
            <?php if (!$forceChange): ?>
            <a href="<?php echo appUrl('admin/'); ?>" class="btn btn--light">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
