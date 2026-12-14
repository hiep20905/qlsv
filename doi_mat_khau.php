<?php
require_once 'includes/init.php';
require_login();

$u = $_SESSION['user'];
$loi = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cu       = $_POST['mat_khau_cu'];
    $moi      = $_POST['mat_khau_moi'];
    $nhap_lai = $_POST['nhap_lai'];

    $tk = q_one("SELECT password FROM taikhoan WHERE id = ?", [$u['id']]);

    if (!password_verify($cu, $tk['password'])) {
        $loi = 'Mật khẩu hiện tại không đúng.';
    } elseif (strlen($moi) < 6) {
        $loi = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    } elseif ($moi != $nhap_lai) {
        $loi = 'Nhập lại mật khẩu không khớp.';
    } elseif ($moi == $cu) {
        $loi = 'Mật khẩu mới phải khác mật khẩu cũ.';
    } else {
        q("UPDATE taikhoan SET password = ?, doi_mat_khau = 0 WHERE id = ?",
          [password_hash($moi, PASSWORD_DEFAULT), $u['id']]);
        $_SESSION['user']['doi_mat_khau'] = 0;
        flash('Đổi mật khẩu thành công.');
        redirect('index.php');
    }
}

$title = 'Đổi mật khẩu';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-1"><i class="bi bi-key text-primary me-2"></i>Đổi mật khẩu</h5>
                <p class="text-secondary small">Mật khẩu mới tối thiểu 6 ký tự.</p>

                <?php if ($u['doi_mat_khau']): ?>
                    <div class="alert alert-warning d-flex gap-2 small">
                        <i class="bi bi-shield-exclamation"></i>
                        Đây là lần đăng nhập đầu tiên, bạn cần đổi mật khẩu trước khi sử dụng hệ thống.
                    </div>
                <?php endif; ?>
                <?php if ($loi): ?>
                    <div class="alert alert-danger d-flex gap-2 small"><i class="bi bi-x-circle-fill"></i> <?= $loi ?></div>
                <?php endif; ?>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" name="mat_khau_cu" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu mới</label>
                        <input type="password" name="mat_khau_moi" class="form-control" required minlength="6">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Nhập lại mật khẩu mới</label>
                        <input type="password" name="nhap_lai" class="form-control" required minlength="6">
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i> Lưu mật khẩu</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
