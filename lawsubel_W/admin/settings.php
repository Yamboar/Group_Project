<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/SettingsModel.php';

$settingsModel = new SettingsModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $allSettings = $settingsModel->getAll();
    $updates = [];
    $invalid = [];

    foreach ($allSettings as $setting) {
        $key       = $setting['setting_key'];
        $inputType = $setting['input_type'];

        if ($inputType === 'checkbox') {
            $updates[$key] = isset($_POST[$key]) ? '1' : '0';
            continue;
        }
        if (!isset($_POST[$key])) continue;

        $value = $inputType === 'textarea'
            ? mb_substr(str_replace("\0", '', trim((string)$_POST[$key])), 0, 5000)
            : mb_substr(trim(str_replace(["\r", "\n", "\0"], '', (string)$_POST[$key])), 0, 500);

        if ($inputType === 'email' && $value !== '' && !isValidEmail($value)) {
            $invalid[] = $setting['label'] ?: $key;
            continue;
        }
        if ($inputType === 'url' && $value !== '' && filter_var($value, FILTER_VALIDATE_URL) === false) {
            $invalid[] = $setting['label'] ?: $key;
            continue;
        }
        $updates[$key] = $value;
    }

    if ($invalid) {
        setFlash('error', 'Please check these fields: ' . implode(', ', $invalid) . '. Changes were not saved.');
        redirect(BASE_URL . '/admin/settings.php');
    }

    if (!empty($updates)) {
        $settingsModel->updateMultiple($updates);
        setFlash('success', 'Settings saved successfully.');
    }
    redirect(BASE_URL . '/admin/settings.php');
}

$allSettings    = $settingsModel->getAll();
$groups         = [];
foreach ($allSettings as $s) {
    $groups[$s['setting_group']][] = $s;
}

$adminPageTitle = 'Site Settings';
$adminSection   = 'settings';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Site Settings</h2>
</div>

<form method="POST" action="<?php echo appUrl('admin/settings.php'); ?>" class="admin-form">
    <?php echo csrfField(); ?>

    <!-- Group Tabs -->
    <div class="settings-tabs" id="settings-tabs-nav">
        <?php foreach (array_keys($groups) as $i => $group): ?>
        <button type="button"
                class="settings-tab<?php echo $i === 0 ? ' settings-tab--active' : ''; ?>"
                data-group="<?php echo e($group); ?>">
            <?php echo ucfirst($group); ?>
        </button>
        <?php endforeach; ?>
    </div>

    <?php foreach ($groups as $groupName => $settings): ?>
    <div class="settings-group" data-group="<?php echo e($groupName); ?>">
        <div class="admin-card">
            <div class="admin-card__header">
                <h3 class="admin-card__title"><?php echo ucfirst($groupName); ?> Settings</h3>
            </div>
            <?php foreach ($settings as $s): ?>
            <div class="form-group">
                <label for="setting_<?php echo e($s['setting_key']); ?>" class="form-label">
                    <?php echo e($s['label'] ?: $s['setting_key']); ?>
                </label>

                <?php if ($s['input_type'] === 'textarea'): ?>
                <textarea id="setting_<?php echo e($s['setting_key']); ?>"
                          name="<?php echo e($s['setting_key']); ?>"
                          class="form-control"
                          rows="4"><?php echo e($s['setting_value'] ?? ''); ?></textarea>

                <?php elseif ($s['input_type'] === 'checkbox'): ?>
                <label class="form-check">
                    <input type="checkbox"
                           id="setting_<?php echo e($s['setting_key']); ?>"
                           name="<?php echo e($s['setting_key']); ?>"
                           value="1"
                           <?php echo ($s['setting_value'] ?? '0') === '1' ? 'checked' : ''; ?>>
                    Enable
                </label>

                <?php else: ?>
                <input type="<?php echo e($s['input_type']); ?>"
                       id="setting_<?php echo e($s['setting_key']); ?>"
                       name="<?php echo e($s['setting_key']); ?>"
                       class="form-control"
                       value="<?php echo e($s['setting_value'] ?? ''); ?>">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <div style="position:sticky; bottom:0; background:var(--color-gray-100); padding:1rem 0; margin-top:0.5rem;">
        <button type="submit" class="btn btn--primary btn--lg">
            <i class="fas fa-save" aria-hidden="true"></i> Save All Settings
        </button>
    </div>
</form>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
