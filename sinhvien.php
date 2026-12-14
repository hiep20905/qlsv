<?php
require_once 'includes/init.php';
require_once 'includes/mailer.php';
require_admin();

// ===== XỬ LÝ FORM: thêm / sửa / xóa =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $ma_sv  = trim($_POST['ma_sv']);

    // Các trường của form thêm/sửa (khi xóa thì không dùng tới)
    $ho_ten    = trim($_POST['ho_ten'] ?? '');
    $ngay_sinh = null_neu_rong($_POST['ngay_sinh'] ?? '');
    $gioi_tinh = $_POST['gioi_tinh'] ?? 'Nam';
    $email     = trim($_POST['email'] ?? '');
    $so_dt     = null_neu_rong($_POST['so_dt'] ?? '');
    $dia_chi   = null_neu_rong($_POST['dia_chi'] ?? '');
    $ma_lop    = $_POST['ma_lop'] ?? '';

    try {
        if ($action == 'them') {
            // Thêm sinh viên + tạo tài khoản: dùng transaction để hoặc thành công cả 2, hoặc không lưu gì
            $conn->begin_transaction();
            q("INSERT INTO sinhvien (ma_sv, ho_ten, ngay_sinh, gioi_tinh, email, so_dt, dia_chi, ma_lop)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
              [$ma_sv, $ho_ten, $ngay_sinh, $gioi_tinh, $email, $so_dt, $dia_chi, $ma_lop]);

            // Tài khoản: username = mã SV, mật khẩu mặc định 123456, bắt đổi mật khẩu lần đầu
            $mat_khau = MAT_KHAU_MAC_DINH;
            q("INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau) VALUES (?, ?, 'sinhvien', ?, 1)",
              [$ma_sv, password_hash($mat_khau, PASSWORD_DEFAULT), $ma_sv]);
            $conn->commit();

            $msg = "Đã thêm sinh viên $ma_sv. Tài khoản: $ma_sv / mật khẩu: $mat_khau";
            if (!empty($_POST['gui_mail'])) {
                $msg .= gui_tai_khoan($ma_sv, $email, $ma_sv, $mat_khau)
                      ? ' (đã gửi qua email)'
                      : ' (gửi email thất bại, xem trang Gửi mail)';
            }
            flash($msg);
        } elseif ($action == 'sua') {
            q("UPDATE sinhvien SET ho_ten = ?, ngay_sinh = ?, gioi_tinh = ?, email = ?, so_dt = ?, dia_chi = ?, ma_lop = ?
               WHERE ma_sv = ?",
              [$ho_ten, $ngay_sinh, $gioi_tinh, $email, $so_dt, $dia_chi, $ma_lop, $ma_sv]);
            flash("Đã cập nhật sinh viên $ma_sv.");
        } elseif ($action == 'xoa') {
            // ON DELETE CASCADE: điểm, tài khoản, log mail của SV cũng bị xóa theo
            q("DELETE FROM sinhvien WHERE ma_sv = ?", [$ma_sv]);
            flash("Đã xóa sinh viên $ma_sv.");
        }
    } catch (mysqli_sql_exception $ex) {
        $conn->rollback();
        flash(thong_bao_loi($ex), 'danger');
    }
    redirect('sinhvien.php');
}

// ===== LẤY DỮ LIỆU ĐỂ HIỂN THỊ =====
$ds_lop = q_all("SELECT ma_lop, ten_lop FROM lop ORDER BY ma_lop");

// Trang này có 2 chế độ: hiện FORM (khi ?them hoặc ?sua=...) hoặc hiện DANH SÁCH
$hien_form = isset($_GET['them']) || isset($_GET['sua']);
$sua = null;
if (isset($_GET['sua'])) {
    $sua = q_one("SELECT * FROM sinhvien WHERE ma_sv = ?", [$_GET['sua']]);
}

// Tìm kiếm + lọc: ghép thêm điều kiện WHERE tùy theo người dùng nhập gì
$tu_khoa = trim($_GET['tu_khoa'] ?? '');
$loc_lop = $_GET['ma_lop'] ?? '';

$sql = "SELECT s.*, l.ten_lop FROM sinhvien s JOIN lop l ON l.ma_lop = s.ma_lop WHERE 1 = 1";
$params = [];
if ($tu_khoa != '') {
    $sql .= " AND (s.ma_sv LIKE ? OR s.ho_ten LIKE ? OR s.email LIKE ?)";
    $params[] = "%$tu_khoa%";
    $params[] = "%$tu_khoa%";
    $params[] = "%$tu_khoa%";
}
if ($loc_lop != '') {
    $sql .= " AND s.ma_lop = ?";
    $params[] = $loc_lop;
}
$sql .= " ORDER BY s.ma_sv";
$ds_sv = q_all($sql, $params);

$title = 'Quản lý sinh viên';
include 'includes/header.php';
?>

<?php if ($hien_form): ?>
<!-- ========== FORM THÊM / SỬA ========== -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="sinhvien.php" class="btn btn-light" title="Quay lại"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h4 class="fw-bold mb-0"><?= $sua ? 'Sửa thông tin sinh viên' : 'Thêm sinh viên mới' ?></h4>
        <small class="text-secondary"><?= $sua ? e($sua['ma_sv'] . ' · ' . $sua['ho_ten']) : 'Tài khoản đăng nhập sẽ được tạo tự động, mật khẩu mặc định ' . MAT_KHAU_MAC_DINH ?></small>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="post">
            <input type="hidden" name="action" value="<?= $sua ? 'sua' : 'them' ?>">

            <h6 class="text-primary fw-semibold mb-3"><i class="bi bi-person-vcard me-2"></i>Thông tin cá nhân</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Mã sinh viên</label>
                    <input name="ma_sv" class="form-control" maxlength="10" required placeholder="VD: SV008"
                           value="<?= e($sua['ma_sv'] ?? '') ?>" <?= $sua ? 'readonly' : '' ?>>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Họ tên</label>
                    <input name="ho_ten" class="form-control" maxlength="100" required value="<?= e($sua['ho_ten'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Ngày sinh</label>
                    <input type="date" name="ngay_sinh" class="form-control" value="<?= e($sua['ngay_sinh'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Giới tính</label>
                    <select name="gioi_tinh" class="form-select">
                        <?php foreach (['Nam', 'Nữ', 'Khác'] as $gt): ?>
                            <option <?= ($sua['gioi_tinh'] ?? '') == $gt ? 'selected' : '' ?>><?= $gt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Lớp</label>
                    <select name="ma_lop" class="form-select" required>
                        <option value="">-- Chọn lớp --</option>
                        <?php foreach ($ds_lop as $l): ?>
                            <option value="<?= e($l['ma_lop']) ?>" <?= ($sua['ma_lop'] ?? '') == $l['ma_lop'] ? 'selected' : '' ?>>
                                <?= e($l['ma_lop'] . ' - ' . $l['ten_lop']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h6 class="text-primary fw-semibold mb-3"><i class="bi bi-telephone me-2"></i>Liên hệ</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" maxlength="100" required value="<?= e($sua['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Số điện thoại</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-phone"></i></span>
                        <input name="so_dt" class="form-control" maxlength="15" value="<?= e($sua['so_dt'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">Địa chỉ</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                        <input name="dia_chi" class="form-control" maxlength="200" value="<?= e($sua['dia_chi'] ?? '') ?>">
                    </div>
                </div>
                <?php if (!$sua): ?>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="checkbox" name="gui_mail" value="1" class="form-check-input" id="gui_mail" role="switch">
                            <label class="form-check-label" for="gui_mail">Gửi thông tin tài khoản qua email cho sinh viên</label>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <hr class="my-4">
            <div class="d-flex gap-2 justify-content-end">
                <a href="sinhvien.php" class="btn btn-light">Hủy</a>
                <button class="btn btn-primary px-4">
                    <i class="bi <?= $sua ? 'bi-check-lg' : 'bi-plus-lg' ?> me-1"></i><?= $sua ? 'Cập nhật' : 'Thêm sinh viên' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- ========== DANH SÁCH ========== -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Danh sách sinh viên</h4>
        <p class="text-secondary mb-0">Tìm thấy <?= count($ds_sv) ?> sinh viên</p>
    </div>
    <a href="sinhvien.php?them=1" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Thêm sinh viên</a>
</div>

<div class="card border-0 shadow-sm">
    <!-- Ô tìm kiếm + lọc theo lớp (dùng GET để giữ điều kiện trên URL) -->
    <div class="card-header bg-white py-3">
        <form method="get" class="row g-2">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input name="tu_khoa" class="form-control border-start-0" placeholder="Tìm theo mã, họ tên, email..." value="<?= e($tu_khoa) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="ma_lop" class="form-select">
                    <option value="">Tất cả lớp</option>
                    <?php foreach ($ds_lop as $l): ?>
                        <option value="<?= e($l['ma_lop']) ?>" <?= $loc_lop == $l['ma_lop'] ? 'selected' : '' ?>><?= e($l['ma_lop']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i>Lọc</button>
                <?php if ($tu_khoa != '' || $loc_lop != ''): ?>
                    <a href="sinhvien.php" class="btn btn-light" title="Xóa bộ lọc"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-secondary">
                <tr><th class="ps-3">Sinh viên</th><th>Ngày sinh</th><th>Giới tính</th><th>Liên hệ</th><th>Lớp</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($ds_sv as $s): ?>
                <tr>
                    <td class="ps-3">
                        <div class="d-flex align-items-center gap-2">
                            <!-- Avatar: chữ cái đầu của tên -->
                            <div class="rounded-circle bg-primary-subtle text-primary fw-semibold d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 40px; height: 40px"><?= e(chu_cai_dau($s['ho_ten'])) ?></div>
                            <div>
                                <div class="fw-semibold"><?= e($s['ho_ten']) ?></div>
                                <small class="text-secondary"><?= e($s['ma_sv']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?= $s['ngay_sinh'] ? date('d/m/Y', strtotime($s['ngay_sinh'])) : '<span class="text-secondary">—</span>' ?></td>
                    <td>
                        <?php if ($s['gioi_tinh'] == 'Nam'): ?>
                            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis"><i class="bi bi-gender-male"></i> Nam</span>
                        <?php elseif ($s['gioi_tinh'] == 'Nữ'): ?>
                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis"><i class="bi bi-gender-female"></i> Nữ</span>
                        <?php else: ?>
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">Khác</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="small"><i class="bi bi-envelope text-secondary me-1"></i><?= e($s['email']) ?></div>
                        <?php if ($s['so_dt']): ?>
                            <div class="small"><i class="bi bi-phone text-secondary me-1"></i><?= e($s['so_dt']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-dark-subtle text-dark-emphasis"><?= e($s['ma_lop']) ?></span></td>
                    <td class="text-end pe-3 text-nowrap">
                        <a href="sv.php?ma_sv=<?= urlencode($s['ma_sv']) ?>" class="btn btn-sm btn-light" title="Bảng điểm">
                            <i class="bi bi-file-earmark-text text-info"></i>
                        </a>
                        <a href="sinhvien.php?sua=<?= urlencode($s['ma_sv']) ?>" class="btn btn-sm btn-light" title="Sửa">
                            <i class="bi bi-pencil text-warning"></i>
                        </a>
                        <form method="post" class="d-inline"
                              onsubmit="return confirm('Xóa sinh viên này? Điểm và tài khoản của sinh viên cũng bị xóa.')">
                            <input type="hidden" name="action" value="xoa">
                            <input type="hidden" name="ma_sv" value="<?= e($s['ma_sv']) ?>">
                            <button class="btn btn-sm btn-light" title="Xóa"><i class="bi bi-trash text-danger"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$ds_sv): ?>
                <tr>
                    <td colspan="6" class="text-center text-secondary py-5">
                        <i class="bi bi-search fs-1 d-block mb-2"></i> Không tìm thấy sinh viên nào
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
