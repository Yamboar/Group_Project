<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/FaqModel.php';

$faqModel = new FaqModel();
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $faqId  = (int)($_POST['faq_id'] ?? 0);

    if ($action === 'create') {
        $question = sanitizeString($_POST['question'] ?? '', 500);
        $answer   = sanitizeString($_POST['answer'] ?? '', 5000);
        if (mb_strlen($question) < 5) {
            $errors['question'] = 'Question is required.';
        } elseif (mb_strlen($answer) < 2) {
            $errors['answer'] = 'Answer is required.';
        } else {
            $faqModel->create([
                'question'      => $question,
                'answer'        => $answer,
                'category'      => sanitizeString($_POST['category'] ?? 'General', 80),
                'display_order' => (int)($_POST['display_order'] ?? 0),
                'is_active'     => isset($_POST['is_active']) ? 1 : 0,
            ]);
            setFlash('success', 'FAQ added.');
            redirect(BASE_URL . '/admin/faqs.php');
        }
    } elseif ($action === 'delete' && $faqId > 0) {
        $faqModel->delete($faqId);
        setFlash('success', 'FAQ deleted.');
        redirect(BASE_URL . '/admin/faqs.php');
    } elseif ($action === 'toggle_active' && $faqId > 0) {
        $faq = $faqModel->getById($faqId);
        if ($faq) {
            $faqModel->update($faqId, array_merge($faq, ['is_active' => $faq['is_active'] ? 0 : 1]));
            setFlash('success', 'FAQ status updated.');
        }
        redirect(BASE_URL . '/admin/faqs.php');
    } elseif ($action === 'update' && $faqId > 0) {
        $faqModel->update($faqId, [
            'question'      => sanitizeString($_POST['question'] ?? '', 500),
            'answer'        => sanitizeString($_POST['answer'] ?? '', 5000),
            'category'      => sanitizeString($_POST['category'] ?? 'General', 80),
            'display_order' => (int)($_POST['display_order'] ?? 0),
            'is_active'     => isset($_POST['is_active']) ? 1 : 0,
        ]);
        setFlash('success', 'FAQ updated.');
        redirect(BASE_URL . '/admin/faqs.php');
    }
}

$faqs           = $faqModel->getAll();
$editId         = (int)($_GET['edit'] ?? 0);
$editFaq        = $editId ? $faqModel->getById($editId) : null;
$adminPageTitle = 'FAQs';
$adminSection   = 'faqs';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">FAQs</h2>
</div>

<!-- Add / Edit FAQ Form -->
<div class="admin-card">
    <div class="admin-card__header">
        <h3 class="admin-card__title"><?php echo $editFaq ? 'Edit FAQ' : 'Add New FAQ'; ?></h3>
        <?php if ($editFaq): ?><a href="<?php echo appUrl('admin/faqs.php'); ?>" class="btn btn--light btn--sm">Cancel Edit</a><?php endif; ?>
    </div>
    <form method="POST" action="<?php echo appUrl('admin/faqs.php'); ?>" class="admin-form">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="<?php echo $editFaq ? 'update' : 'create'; ?>">
        <?php if ($editFaq): ?><input type="hidden" name="faq_id" value="<?php echo $editFaq['id']; ?>"><?php endif; ?>

        <div class="form-group">
            <label for="question" class="form-label">Question <span class="form-required">*</span></label>
            <input type="text" id="question" name="question" class="form-control"
                   value="<?php echo e($editFaq ? $editFaq['question'] : ($_POST['question'] ?? '')); ?>"
                   required maxlength="500" placeholder="What is your question?">
            <?php if (isset($errors['question'])): ?><div class="form-error"><?php echo e($errors['question']); ?></div><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="answer" class="form-label">Answer <span class="form-required">*</span></label>
            <textarea id="answer" name="answer" class="form-control" rows="5" required maxlength="5000" placeholder="Detailed answer..."><?php echo e($editFaq ? $editFaq['answer'] : ($_POST['answer'] ?? '')); ?></textarea>
            <?php if (isset($errors['answer'])): ?><div class="form-error"><?php echo e($errors['answer']); ?></div><?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category" class="form-label">Category</label>
                <input type="text" id="category" name="category" class="form-control"
                       value="<?php echo e($editFaq ? $editFaq['category'] : ($_POST['category'] ?? 'General')); ?>"
                       maxlength="80" placeholder="e.g. General, Borehole Services, Provisions">
            </div>
            <div class="form-group">
                <label for="display_order" class="form-label">Display Order</label>
                <input type="number" id="display_order" name="display_order" class="form-control"
                       value="<?php echo e($editFaq ? $editFaq['display_order'] : '0'); ?>" min="0">
            </div>
        </div>

        <label class="form-check" style="margin-bottom:1rem;">
            <input type="checkbox" name="is_active" value="1"
                   <?php echo ($editFaq ? $editFaq['is_active'] : ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['is_active']))) ? 'checked' : ''; ?>>
            Active (visible on FAQ page)
        </label>

        <button type="submit" class="btn btn--primary btn--sm">
            <i class="fas fa-save" aria-hidden="true"></i> <?php echo $editFaq ? 'Update FAQ' : 'Add FAQ'; ?>
        </button>
    </form>
</div>

<!-- FAQs Table -->
<div class="admin-card" style="padding:0;">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Question</th>
                    <th>Category</th>
                    <th>Order</th>
                    <th>Active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($faqs)): ?>
                <tr><td colspan="5" style="text-align:center; padding:2rem; color:var(--color-text-light);">No FAQs yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($faqs as $faq): ?>
                <tr>
                    <td class="cell-truncate" style="max-width:320px;"><?php echo e($faq['question']); ?></td>
                    <td><?php echo e($faq['category'] ?? 'General'); ?></td>
                    <td><?php echo $faq['display_order']; ?></td>
                    <td><?php echo $faq['is_active'] ? '<span class="badge badge--green">Active</span>' : '<span class="badge badge--gray">Inactive</span>'; ?></td>
                    <td>
                        <div class="actions">
                            <a href="<?php echo appUrl('admin/faqs.php'); ?>?edit=<?php echo $faq['id']; ?>" class="btn btn--light btn--xs" title="Edit">
                                <i class="fas fa-edit" aria-hidden="true"></i>
                            </a>
                            <form method="POST" action="<?php echo appUrl('admin/faqs.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="faq_id" value="<?php echo $faq['id']; ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <button type="submit" class="btn btn--warning btn--xs" title="Toggle Active">
                                    <i class="fas fa-toggle-<?php echo $faq['is_active'] ? 'on' : 'off'; ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                            <form method="POST" action="<?php echo appUrl('admin/faqs.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="faq_id" value="<?php echo $faq['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn--danger btn--xs" data-confirm="Delete this FAQ?" title="Delete">
                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
