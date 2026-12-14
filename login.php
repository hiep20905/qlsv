<?php
require_once 'includes/init.php';

// Đã đăng nhập rồi thì vào thẳng trang chủ
if (!empty($_SESSION['user'])) {
    redirect('index.php');
}

$loi = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tk = q_one("SELECT * FROM taikhoan WHERE username = ?", [trim($_POST['username'])]);

    // password_verify so mật khẩu nhập vào với chuỗi hash lưu trong CSDL
    if ($tk && password_verify($_POST['password'], $tk['password'])) {
        session_regenerate_id(true);     // chống tấn công cố định session
        unset($tk['password']);          // không lưu hash vào session
        $_SESSION['user'] = $tk;
        redirect('index.php');
    }
    $loi = 'Sai tên đăng nhập hoặc mật khẩu.';
}

$title = 'Đăng nhập';
include 'includes/header.php';
?>

<!-- Nền gradient phủ toàn màn hình, form nằm giữa -->
<div class="min-vh-100 d-flex align-items-center justify-content-center bg-primary bg-gradient p-3">
    <div class="card border-0 shadow-lg rounded-4" style="width: 100%; max-width: 400px">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle mb-3"
                     style="width: 72px; height: 72px">
                    <i class="bi bi-mortarboard-fill fs-1"></i>
                </div>
                <h4 class="fw-bold mb-1">Quản lý sinh viên</h4>
                <p class="text-secondary small mb-0">Đăng nhập để tiếp tục</p>
            </div>

            <?php if ($loi): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2">
                    <i class="bi bi-x-circle-fill"></i> <?= $loi ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="form-floating mb-3">
                    <input type="text" name="username" id="username" class="form-control" placeholder="Tên đăng nhập"
                           required autofocus value="<?= e($_POST['username'] ?? '') ?>">
                    <label for="username"><i class="bi bi-person me-1"></i> Tên đăng nhập</label>
                </div>
                <div class="form-floating mb-4">
                    <input type="password" name="password" id="password" class="form-control" placeholder="Mật khẩu" required>
                    <label for="password"><i class="bi bi-lock me-1"></i> Mật khẩu</label>
                </div>
                <button class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
                </button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
