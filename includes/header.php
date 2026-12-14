<?php
// Phần đầu trang: khai báo Bootstrap, sidebar menu, thanh trên cùng, thông báo flash.
// Trang gọi file này có thể đặt $title trước khi include.
$u = $_SESSION['user'] ?? null;
$trang_hien_tai = basename($_SERVER['PHP_SELF']);

// Menu: file => [tên hiển thị, icon Bootstrap Icons]
$menu_admin = [
    'index.php'    => ['Tổng quan', 'bi-speedometer2'],
    'sinhvien.php' => ['Sinh viên', 'bi-people'],
    'lop.php'      => ['Lớp', 'bi-building'],
    'monhoc.php'   => ['Môn học', 'bi-journal-bookmark'],
    'diem.php'     => ['Nhập điểm', 'bi-pencil-square'],
    'email.php'    => ['Gửi mail', 'bi-envelope'],
    'taikhoan.php' => ['Tài khoản', 'bi-person-gear'],
];
$menu_sv = ['sv.php' => ['Hồ sơ & bảng điểm', 'bi-person-badge']];

// Icon cho từng loại thông báo flash
$icon_flash = ['success' => 'bi-check-circle-fill', 'danger' => 'bi-x-circle-fill', 'warning' => 'bi-exclamation-triangle-fill'];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Quản lý sinh viên') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Be Vietnam Pro', sans-serif; }
    </style>
</head>
<body class="bg-body-tertiary">

<?php if ($u): ?>
<div class="d-flex">

    <!-- ===== SIDEBAR: màn hình lớn luôn hiện, màn hình nhỏ thành menu trượt (offcanvas) ===== -->
    <div class="bg-dark" data-bs-theme="dark">
        <aside class="offcanvas-lg offcanvas-start sticky-lg-top" tabindex="-1" id="sidebar" style="width: 250px">
            <!-- Nút đóng: chỉ hiện trên màn hình nhỏ -->
            <div class="offcanvas-header pb-0">
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
            </div>
            <div class="offcanvas-body flex-column p-3">
                <a href="index.php" class="d-flex align-items-center gap-2 text-white text-decoration-none fs-5 fw-bold mb-4 px-2">
                    <i class="bi bi-mortarboard-fill text-primary fs-3"></i> QLSV
                </a>
                <ul class="nav nav-pills flex-column gap-1">
                    <?php foreach (($u['role'] == 'admin' ? $menu_admin : $menu_sv) as $file => [$ten, $icon]): ?>
                        <li class="nav-item">
                            <a href="<?= $file ?>"
                               class="nav-link d-flex align-items-center gap-2 <?= $file == $trang_hien_tai ? 'active' : 'text-white-50' ?>">
                                <i class="bi <?= $icon ?>"></i> <?= $ten ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>
    </div>

    <!-- ===== NỘI DUNG CHÍNH ===== -->
    <div class="flex-grow-1 min-vh-100" style="min-width: 0">
        <!-- Thanh trên cùng -->
        <nav class="navbar bg-white border-bottom px-3 px-lg-4 sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar">
                    <i class="bi bi-list"></i>
                </button>
                <span class="fw-semibold"><?= e($title ?? '') ?></span>
            </div>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-5 text-primary"></i>
                    <span class="d-none d-sm-inline"><?= e($u['username']) ?></span>
                    <span class="badge rounded-pill text-bg-<?= $u['role'] == 'admin' ? 'dark' : 'secondary' ?>"><?= $u['role'] ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><a class="dropdown-item" href="doi_mat_khau.php"><i class="bi bi-key me-2"></i>Đổi mật khẩu</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</a></li>
                </ul>
            </div>
        </nav>

        <main class="p-3 p-lg-4">
<?php else: ?>
        <main>
<?php endif; ?>

<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; ?>
    <div class="alert alert-<?= $f['type'] ?> alert-dismissible fade show d-flex align-items-center gap-2 border-0 shadow-sm">
        <i class="bi <?= $icon_flash[$f['type']] ?? 'bi-info-circle-fill' ?>"></i>
        <div><?= e($f['msg']) ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
