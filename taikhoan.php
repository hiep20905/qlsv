<?php
require_once 'includes/init.php';
require_once 'includes/mailer.php';
require_admin();

$toi = $_SESSION['user'];   // tài khoản đang đăng nhập

// ===== XỬ LÝ FORM =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    try {
        if ($action == 'them') {
            $username = trim($_POST['username']);
            $role     = $_POST['role'];
            $ma_sv    = null_neu_rong($_POST['ma_sv']);

            // Quy tắc: admin không gắn SV, tài khoản sinh viên bắt buộc có mã SV
            if ($role == 'admin') {
                $ma_sv = null;
            } elseif ($ma_sv === null) {
                throw new Exception('Tài khoản sinh viên phải chọn mã sinh viên.');
            }

            $mat_khau = MAT_KHAU_MAC_DINH;
            q("INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau) VALUES (?, ?, ?, ?, 1)",
              [$username, password_hash($mat_khau, PASSWORD_DEFAULT), $role, $ma_sv]);
            flash("Đã tạo tài khoản $username, mật khẩu: $mat_khau");
        } elseif ($action == 'reset') {
            // Đặt lại mật khẩu ngẫu nhiên và bắt đổi ở lần đăng nhập tới
            $tk = q_one("SELECT t.*, s.email FROM taikhoan t LEFT JOIN sinhvien s ON s.ma_sv = t.ma_sv WHERE t.id = ?",
                        [$_POST['id']]);
            $mat_khau = mat_khau_ngau_nhien();
            q("UPDATE taikhoan SET password = ?, doi_mat_khau = 1 WHERE id = ?",
              [password_hash($mat_khau, PASSWORD_DEFAULT), $tk['id']]);

            $msg = "Mật khẩu mới của {$tk['username']}: $mat_khau";
            if ($tk['email'] && !empty($_POST['gui_mail'])) {
                $msg .= gui_tai_khoan($tk['ma_sv'], $tk['email'], $tk['username'], $mat_khau)
                      ? ' (đã gửi qua email)'
                      : ' (gửi email thất bại)';
            }
            flash($msg);
        } elseif ($action == 'xoa') {
            if ($_POST['id'] == $toi['id']) {
                throw new Exception('Không thể tự xóa tài khoản đang đăng nhập.');
            }
            q("DELETE FROM taikhoan WHERE id = ?", [$_POST['id']]);
            flash('Đã xóa tài khoản.');
        }
    } catch (mysqli_sql_exception $ex) {
        flash(thong_bao_loi($ex), 'danger');
    } catch (Exception $ex) {
        flash($ex->getMessage(), 'danger');
    }
    redirect('taikhoan.php');
}

// ===== LẤY DỮ LIỆU =====
$ds_tk = q_all("SELECT t.*, s.ho_ten, s.email
                FROM taikhoan t LEFT JOIN sinhvien s ON s.ma_sv = t.ma_sv
                ORDER BY t.role, t.username");

// Sinh viên chưa có tài khoản (để chọn khi tạo tài khoản sinh viên)
$sv_chua_co_tk = q_all("SELECT s.ma_sv, s.ho_ten FROM sinhvien s
                        LEFT JOIN taikhoan t ON t.ma_sv = s.ma_sv
                        WHERE t.id IS NULL ORDER BY s.ma_sv");

$title = 'Tài khoản';
include 'includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Quản lý tài khoản</h4>
    <p class="text-secondary mb-0">Có <?= count($ds_tk) ?> tài khoản. Mật khẩu được lưu dạng mã hóa, chỉ có thể đặt lại.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-semibold"><i class="bi bi-person-plus text-primary me-2"></i>Tạo tài khoản</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="them">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input name="username" class="form-control" maxlength="50" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Vai trò</label>
                        <select name="role" class="form-select">
                            <option value="admin">admin</option>
                            <option value="sinhvien">sinhvien</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sinh viên <small class="text-secondary">(chỉ với vai trò sinhvien)</small></label>
                        <select name="ma_sv" class="form-select">
                            <option value="">-- Không --</option>
                            <?php foreach ($sv_chua_co_tk as $s): ?>
                                <option value="<?= e($s['ma_sv']) ?>"><?= e($s['ma_sv'] . ' - ' . $s['ho_ten']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="alert alert-light border small d-flex gap-2">
                        <i class="bi bi-info-circle text-primary"></i>
                        <div>Mật khẩu mặc định là <b><?= MAT_KHAU_MAC_DINH ?></b>. Người dùng phải đổi mật khẩu ở lần đăng nhập đầu.</div>
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Tạo tài khoản</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-secondary">
                        <tr><th class="ps-3">Tài khoản</th><th>Vai trò</th><th>Trạng thái</th><th>Ngày tạo</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ds_tk as $t): ?>
                        <tr>
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi <?= $t['role'] == 'admin' ? 'bi-shield-lock-fill text-dark' : 'bi-person-fill text-primary' ?> fs-4"></i>
                                    <div>
                                        <div class="fw-semibold">
                                            <?= e($t['username']) ?>
                                            <?php if ($t['id'] == $toi['id']): ?>
                                                <span class="badge bg-primary-subtle text-primary-emphasis">bạn</span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-secondary"><?= e($t['ho_ten'] ?? 'Quản trị viên') ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= $t['role'] == 'admin' ? 'text-bg-dark' : 'bg-secondary-subtle text-secondary-emphasis' ?>"><?= $t['role'] ?></span>
                            </td>
                            <td>
                                <?php if ($t['doi_mat_khau']): ?>
                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i> Chờ đổi MK</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><i class="bi bi-check-circle"></i> Hoạt động</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-nowrap"><?= date('d/m/Y', strtotime($t['created_at'])) ?></td>
                            <td class="text-end pe-3 text-nowrap">
                                <form method="post" class="d-inline" onsubmit="return confirm('Đặt lại mật khẩu tài khoản này?')">
                                    <input type="hidden" name="action" value="reset">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <?php if ($t['email']): ?>
                                        <input type="hidden" name="gui_mail" value="1">
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-light" title="Đặt lại mật khẩu"><i class="bi bi-key text-warning"></i></button>
                                </form>
                                <?php if ($t['id'] != $toi['id']): ?>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Xóa tài khoản này?')">
                                        <input type="hidden" name="action" value="xoa">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button class="btn btn-sm btn-light" title="Xóa"><i class="bi bi-trash text-danger"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
