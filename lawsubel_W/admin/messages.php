<?php
require_once __DIR__ . '/includes/admin-auth-check.php';
require_once BASE_PATH . '/models/ContactModel.php';

$contactModel = new ContactModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $msgId  = (int)($_POST['message_id'] ?? 0);
    if ($msgId > 0) {
        if ($action === 'delete') {
            $contactModel->delete($msgId);
            setFlash('success', 'Message deleted.');
        } elseif (in_array($action, ['mark_read', 'mark_replied', 'mark_spam', 'mark_unread'])) {
            $statusMap = ['mark_read' => 'read', 'mark_replied' => 'replied', 'mark_spam' => 'spam', 'mark_unread' => 'unread'];
            $contactModel->updateStatus($msgId, $statusMap[$action]);
            setFlash('success', 'Message status updated.');
        }
    }
    redirect(BASE_URL . '/admin/messages.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$statusFilter   = sanitizeString($_GET['status'] ?? '', 20);
$validStatuses  = ['', 'unread', 'read', 'replied', 'spam'];
if (!in_array($statusFilter, $validStatuses)) $statusFilter = '';

$currentPage   = max(1, (int)($_GET['page'] ?? 1));
$total         = $contactModel->count($statusFilter);
$pager         = paginate($total, ADMIN_ITEMS_PER_PAGE, $currentPage);
$messages      = $contactModel->getAll($statusFilter, ADMIN_ITEMS_PER_PAGE, $pager['offset']);

$unreadCount    = $contactModel->countUnread();
$adminPageTitle = 'Messages';
$adminSection   = 'messages';
require_once BASE_PATH . '/admin/includes/admin-header.php';
?>

<?php renderFlash(); ?>

<div class="admin-page-header">
    <h2 class="admin-page-header__title">
        Messages
        <?php if ($unreadCount > 0): ?><span class="badge badge--red" style="margin-left:0.5rem;"><?php echo $unreadCount; ?> unread</span><?php endif; ?>
    </h2>
</div>

<!-- Status Filter Tabs -->
<div class="filter-tabs">
    <a href="<?php echo appUrl('admin/messages.php'); ?>" class="filter-tab<?php echo $statusFilter === '' ? ' filter-tab--active' : ''; ?>">
        All (<?php echo $contactModel->count(); ?>)
    </a>
    <a href="<?php echo appUrl('admin/messages.php'); ?>?status=unread" class="filter-tab<?php echo $statusFilter === 'unread' ? ' filter-tab--active' : ''; ?>">
        Unread (<?php echo $unreadCount; ?>)
    </a>
    <a href="<?php echo appUrl('admin/messages.php'); ?>?status=read" class="filter-tab<?php echo $statusFilter === 'read' ? ' filter-tab--active' : ''; ?>">
        Read (<?php echo $contactModel->count('read'); ?>)
    </a>
    <a href="<?php echo appUrl('admin/messages.php'); ?>?status=replied" class="filter-tab<?php echo $statusFilter === 'replied' ? ' filter-tab--active' : ''; ?>">
        Replied (<?php echo $contactModel->count('replied'); ?>)
    </a>
    <a href="<?php echo appUrl('admin/messages.php'); ?>?status=spam" class="filter-tab<?php echo $statusFilter === 'spam' ? ' filter-tab--active' : ''; ?>">
        Spam (<?php echo $contactModel->count('spam'); ?>)
    </a>
</div>

<div class="admin-card" style="padding:0;">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Subject</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($messages)): ?>
                <tr><td colspan="6" style="text-align:center; padding:2rem; color:var(--color-text-light);">No messages found.</td></tr>
                <?php endif; ?>
                <?php foreach ($messages as $msg): ?>
                <tr class="<?php echo $msg['status'] === 'unread' ? 'row--unread' : ''; ?>">
                    <td><?php echo e($msg['name']); ?></td>
                    <td style="font-size:0.8rem;">
                        <?php if ($msg['phone']): ?><div><?php echo e($msg['phone']); ?></div><?php endif; ?>
                        <?php if ($msg['email']): ?><div><a href="mailto:<?php echo e($msg['email']); ?>"><?php echo e($msg['email']); ?></a></div><?php endif; ?>
                    </td>
                    <td class="cell-truncate"><?php echo e($msg['subject']); ?></td>
                    <td style="font-size:0.8rem; white-space:nowrap;"><?php echo date('d M Y, H:i', strtotime($msg['created_at'])); ?></td>
                    <td>
                        <?php $statusClasses = ['unread'=>'badge--blue','read'=>'badge--gray','replied'=>'badge--green','spam'=>'badge--red']; ?>
                        <span class="badge <?php echo $statusClasses[$msg['status']] ?? 'badge--gray'; ?>"><?php echo ucfirst($msg['status']); ?></span>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="<?php echo appUrl('admin/message-view.php'); ?>?id=<?php echo $msg['id']; ?>" class="btn btn--light btn--xs" title="View">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </a>
                            <form method="POST" action="<?php echo appUrl('admin/messages.php'); ?>" style="display:inline;">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn--danger btn--xs" data-confirm="Delete this message?" title="Delete">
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

<?php echo paginationLinks($pager, appUrl('admin/messages.php') . ($statusFilter ? '?status=' . urlencode($statusFilter) : '')); ?>

<?php require_once BASE_PATH . '/admin/includes/admin-footer.php'; ?>
