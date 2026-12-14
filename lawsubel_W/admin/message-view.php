<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ContactModel.php';

$contactModel = new ContactModel();
$msgId        = (int)($_GET['id'] ?? 0);
$message      = $msgId ? $contactModel->getById($msgId) : false;

if (!$message) {
    setFlash('error', 'Message not found.');
    redirect(BASE_URL . '/admin/messages.php');
}

// Auto-mark as read on view
if ($message['status'] === 'unread') {
    $contactModel->updateStatus($msgId, 'read');
    $message['status'] = 'read';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $contactModel->delete($msgId);
        setFlash('success', 'Message deleted.');
        redirect(BASE_URL . '/admin/messages.php');
    } elseif (in_array($action, ['mark_replied', 'mark_spam', 'mark_unread'])) {
        $statusMap = ['mark_replied' => 'replied', 'mark_spam' => 'spam', 'mark_unread' => 'unread'];
        $contactModel->updateStatus($msgId, $statusMap[$action]);
        redirect(BASE_URL . '/admin/message-view.php?id=' . $msgId);
    }
}

$adminPageTitle = 'View Message';
$adminSection   = 'messages';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">Message Details</h2>
    <a href="<?php echo appUrl('admin/messages.php'); ?>" class="btn btn--light btn--sm"><i class="fas fa-arrow-left" aria-hidden="true"></i> All Messages</a>
</div>

<div class="admin-card message-view">
    <!-- Status badge -->
    <div style="margin-bottom:1.5rem;">
        <?php $statusClasses = ['unread'=>'badge--blue','read'=>'badge--gray','replied'=>'badge--green','spam'=>'badge--red']; ?>
        <span class="badge <?php echo $statusClasses[$message['status']] ?? 'badge--gray'; ?>" style="font-size:0.85rem; padding:0.3rem 0.9rem;">
            <?php echo ucfirst($message['status']); ?>
        </span>
        <span style="font-size:0.8rem; color:var(--color-text-light); margin-left:1rem;">
            Received: <?php echo date('d F Y, H:i', strtotime($message['created_at'])); ?>
        </span>
    </div>

    <div class="message-view__meta">
        <div class="message-view__meta-item">
            <div class="message-view__meta-label">Name</div>
            <div class="message-view__meta-value"><?php echo e($message['name']); ?></div>
        </div>
        <div class="message-view__meta-item">
            <div class="message-view__meta-label">Subject</div>
            <div class="message-view__meta-value"><?php echo e($message['subject']); ?></div>
        </div>
        <?php if ($message['phone']): ?>
        <div class="message-view__meta-item">
            <div class="message-view__meta-label">Phone</div>
            <div class="message-view__meta-value"><a href="tel:<?php echo e(preg_replace('/\s/', '', $message['phone'])); ?>"><?php echo e($message['phone']); ?></a></div>
        </div>
        <?php endif; ?>
        <?php if ($message['email']): ?>
        <div class="message-view__meta-item">
            <div class="message-view__meta-label">Email</div>
            <div class="message-view__meta-value"><a href="mailto:<?php echo e($message['email']); ?>"><?php echo e($message['email']); ?></a></div>
        </div>
        <?php endif; ?>
        <div class="message-view__meta-item">
            <div class="message-view__meta-label">IP Address</div>
            <div class="message-view__meta-value" style="font-size:0.85rem;"><?php echo e($message['ip_address'] ?? '—'); ?></div>
        </div>
    </div>

    <h3 style="margin-bottom:0.75rem; font-size:0.95rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--color-text-light);">Message</h3>
    <div class="message-view__body"><?php echo nl2br(e($message['message'])); ?></div>

    <!-- Reply buttons -->
    <div style="display:flex; gap:0.75rem; flex-wrap:wrap; margin-bottom:1.5rem;">
        <?php if ($message['email']): ?>
        <a href="mailto:<?php echo e($message['email']); ?>?subject=<?php echo rawurlencode('Re: ' . $message['subject']); ?>"
           class="btn btn--primary btn--sm">
            <i class="fas fa-reply" aria-hidden="true"></i> Reply by Email
        </a>
        <?php endif; ?>
        <?php if ($message['phone']): ?>
        <?php $wa = whatsappLink('Hello ' . $message['name'] . ', this is Lawsubel Enterprise responding to your message: "' . mb_substr($message['subject'], 0, 60) . '"'); ?>
        <?php if ($wa !== '#'): ?>
        <a href="<?php echo e($wa); ?>" class="btn btn--whatsapp btn--sm" target="_blank" rel="noopener noreferrer">
            <i class="fab fa-whatsapp" aria-hidden="true"></i> Reply on WhatsApp
        </a>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="message-view__actions">
        <form method="POST" action="<?php echo appUrl('admin/message-view.php'); ?>?id=<?php echo $msgId; ?>" style="display:inline;">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="mark_replied">
            <button type="submit" class="btn btn--light btn--sm"><i class="fas fa-check" aria-hidden="true"></i> Mark as Replied</button>
        </form>
        <form method="POST" action="<?php echo appUrl('admin/message-view.php'); ?>?id=<?php echo $msgId; ?>" style="display:inline;">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="mark_unread">
            <button type="submit" class="btn btn--light btn--sm"><i class="fas fa-envelope" aria-hidden="true"></i> Mark Unread</button>
        </form>
        <form method="POST" action="<?php echo appUrl('admin/message-view.php'); ?>?id=<?php echo $msgId; ?>" style="display:inline;">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="mark_spam">
            <button type="submit" class="btn btn--warning btn--sm"><i class="fas fa-ban" aria-hidden="true"></i> Mark as Spam</button>
        </form>
        <form method="POST" action="<?php echo appUrl('admin/message-view.php'); ?>?id=<?php echo $msgId; ?>" style="display:inline;">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="delete">
            <button type="submit"
                    class="btn btn--danger btn--sm"
                    data-confirm="Permanently delete this message?">
                <i class="fas fa-trash" aria-hidden="true"></i> Delete
            </button>
        </form>
    </div>
</div>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
