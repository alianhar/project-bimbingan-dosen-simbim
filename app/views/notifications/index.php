<?php
/**
 * Notifications List Page
 */
$title = $title ?? 'Notifikasi';
$notifications = $notifications ?? [];
$unreadCount = $unreadCount ?? 0;
$currentPage = $currentPage ?? 1;
$totalPages = $totalPages ?? 1;
$filter = $filter ?? 'all';

include APP_PATH . '/views/layouts/header.php';
include APP_PATH . '/views/layouts/navbar.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fa fa-bell me-2"></i>Notifikasi
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge bg-danger"><?= $unreadCount ?> belum dibaca</span>
                    <?php endif; ?>
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <?php if ($unreadCount > 0): ?>
                        <form action="<?= base_url('notification/markAllRead') ?>" method="POST" class="d-inline">
                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                <i class="fa fa-check-double"></i> Tandai Semua Sudah Dibaca
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php include APP_PATH . '/views/layouts/flash-messages.php'; ?>
            
            <!-- Filter -->
            <div class="mb-3">
                <div class="btn-group" role="group">
                    <a href="<?= base_url('notification?filter=all') ?>" 
                       class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">
                        Semua
                    </a>
                    <a href="<?= base_url('notification?filter=unread') ?>" 
                       class="btn btn-sm <?= $filter === 'unread' ? 'btn-primary' : 'btn-outline-primary' ?>">
                        Belum Dibaca
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge bg-danger"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
            
            <!-- Notification List -->
            <?php if (empty($notifications)): ?>
                <div class="text-center py-5">
                    <i class="fa fa-bell-slash fa-3x text-muted"></i>
                    <p class="text-muted mt-3">
                        <?= $filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca' : 'Belum ada notifikasi' ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="list-group mb-4">
                    <?php foreach ($notifications as $notif): ?>
                        <?php
                        $icon = Notification::getIcon($notif['type']);
                        $color = Notification::getColor($notif['type']);
                        $isUnread = !$notif['is_read'];
                        $timeAgo = timeAgo($notif['created_at']);
                        
                        // Build link to related item
                        $link = '#';
                        if (!empty($notif['reference_id'])) {
                            $role = Session::get(SESSION_USER_ROLE);
                            if ($role === ROLE_MAHASISWA) {
                                $link = base_url('mahasiswa/appointmentDetail/' . $notif['reference_id']);
                            } elseif ($role === ROLE_DOSEN) {
                                $link = base_url('dosen/appointmentDetail/' . $notif['reference_id']);
                            }
                        }
                        ?>
                        <div class="list-group-item list-group-item-action <?= $isUnread ? 'bg-light border-start border-4 border-primary' : '' ?>">
                            <div class="d-flex w-100 justify-content-between align-items-start">
                                <div class="d-flex">
                                    <div class="me-3">
                                        <span class="badge bg-<?= $color ?> rounded-pill p-2">
                                            <i class="fa fa-<?= $icon ?>"></i>
                                        </span>
                                    </div>
                                    <div>
                                        <h6 class="mb-1 <?= $isUnread ? 'fw-bold' : '' ?>">
                                            <?= e($notif['title']) ?>
                                        </h6>
                                        <p class="mb-1 text-muted small"><?= e($notif['message']) ?></p>
                                        <small class="text-muted">
                                            <i class="fa fa-clock-o"></i> <?= $timeAgo ?>
                                            <?php if (!empty($notif['appointment_date'])): ?>
                                                | <i class="fa fa-calendar"></i> <?= format_date($notif['appointment_date']) ?>
                                                <?php if (!empty($notif['start_time'])): ?>
                                                    <?= format_time($notif['start_time']) ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <?php if (!empty($notif['reference_id'])): ?>
                                        <a href="<?= $link ?>" class="btn btn-sm btn-outline-primary" title="Lihat Detail">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($isUnread): ?>
                                        <form action="<?= base_url('notification/markRead/' . $notif['id']) ?>" method="POST" class="d-inline">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Tandai Sudah Dibaca">
                                                <i class="fa fa-check"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="<?= base_url('notification/delete/' . $notif['id']) ?>" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus notifikasi ini?')">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= base_url('notification?page=' . ($currentPage - 1) . '&filter=' . $filter) ?>">
                                    <i class="fa fa-chevron-left"></i>
                                </a>
                            </li>
                            
                            <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                                <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= base_url('notification?page=' . $i . '&filter=' . $filter) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= base_url('notification?page=' . ($currentPage + 1) . '&filter=' . $filter) ?>">
                                    <i class="fa fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php
// Helper function for time ago format
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Baru saja';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' menit lalu';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' jam lalu';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' hari lalu';
    } else {
        return date('d M Y', $time);
    }
}
?>

<?php include APP_PATH . '/views/layouts/footer.php'; ?>
