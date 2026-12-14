<?php
require_once 'includes/init.php';
require_admin();

// ===== XỬ LÝ FORM: thêm / sửa / xóa =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $ma_lop = trim($_POST['ma_lop']);

    try {
        if ($action == 'them') {
            q("INSERT INTO lop (ma_lop, ten_lop, nganh, nam_nhap_hoc) VALUES (?, ?, ?, ?)",
              [$ma_lop, trim($_POST['ten_lop']), trim($_POST['nganh']), $_POST['nam_nhap_hoc']]);
            flash("Đã thêm lớp $ma_lop.");
        } elseif ($action == 'sua') {
            q("UPDATE lop SET ten_lop = ?, nganh = ?, nam_nhap_hoc = ? WHERE ma_lop = ?",
              [trim($_POST['ten_lop']), trim($_POST['nganh']), $_POST['nam_nhap_hoc'], $ma_lop]);
            flash("Đã cập nhật lớp $ma_lop.");
        } elseif ($action == 'xoa') {
            // Khóa ngoại RESTRICT: lớp còn sinh viên sẽ báo lỗi 1451
            q("DELETE FROM lop WHERE ma_lop = ?", [$ma_lop]);
            flash("Đã xóa lớp $ma_lop.");
        }
    } catch (mysqli_sql_exception $ex) {
        flash(thong_bao_loi($ex), 'danger');
    }
    redirect('lop.php');
}

// ===== LẤY DỮ LIỆU ĐỂ HIỂN THỊ =====
// Đang sửa lớp nào? (lop.php?sua=CNTT01)
$sua = null;
if (isset($_GET['sua'])) {
    $sua = q_one("SELECT * FROM lop WHERE ma_lop = ?", [$_GET['sua']]);
}

$ds_lop = q_all("SELECT l.*, COUNT(s.ma_sv) AS si_so
                 FROM lop l LEFT JOIN sinhvien s ON s.ma_lop = l.ma_lop
                 GROUP BY l.ma_lop, l.ten_lop, l.nganh, l.nam_nhap_hoc
                 ORDER BY l.ma_lop");

$title = 'Quản lý lớp';
include 'includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Quản lý lớp</h4>
    <p class="text-secondary mb-0">Có <?= count($ds_lop) ?> lớp. Không thể xóa lớp còn sinh viên.</p>
</div>

<div class="row g-4">
    <!-- Form thêm / sửa -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-semibold">
                <i class="bi <?= $sua ? 'bi-pencil-square text-warning' : 'bi-plus-circle text-primary' ?> me-2"></i>
                <?= $sua ? 'Sửa lớp ' . e($sua['ma_lop']) : 'Thêm lớp mới' ?>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="<?= $sua ? 'sua' : 'them' ?>">
                    <div class="mb-3">
                        <label class="form-label">Mã lớp</label>
                        <input name="ma_lop" class="form-control" maxlength="10" required placeholder="VD: CNTT03"
                               value="<?= e($sua['ma_lop'] ?? '') ?>" <?= $sua ? 'readonly' : '' ?>>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tên lớp</label>
                        <input name="ten_lop" class="form-control" maxlength="100" required value="<?= e($sua['ten_lop'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ngành</label>
                        <input name="nganh" class="form-control" maxlength="100" required value="<?= e($sua['nganh'] ?? '') ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Năm nhập học</label>
                        <input type="number" name="nam_nhap_hoc" class="form-control" min="2000" max="2100" required
                               value="<?= e($sua['nam_nhap_hoc'] ?? date('Y')) ?>">
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1">
                            <i class="bi <?= $sua ? 'bi-check-lg' : 'bi-plus-lg' ?> me-1"></i><?= $sua ? 'Cập nhật' : 'Thêm lớp' ?>
                        </button>
                        <?php if ($sua): ?>
                            <a href="lop.php" class="btn btn-light">Hủy</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Danh sách -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-secondary">
                        <tr><th class="ps-3">Lớp</th><th>Ngành</th><th class="text-center">Năm NH</th><th class="text-center">Sĩ số</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ds_lop as $l): ?>
                        <tr class="<?= ($sua['ma_lop'] ?? '') == $l['ma_lop'] ? 'table-warning' : '' ?>">
                            <td class="ps-3">
                                <div class="fw-semibold"><?= e($l['ma_lop']) ?></div>
                                <small class="text-secondary"><?= e($l['ten_lop']) ?></small>
                            </td>
                            <td><?= e($l['nganh']) ?></td>
                            <td class="text-center"><?= e($l['nam_nhap_hoc']) ?></td>
                            <td class="text-center">
                                <a href="sinhvien.php?ma_lop=<?= urlencode($l['ma_lop']) ?>"
                                   class="badge rounded-pill bg-primary-subtle text-primary-emphasis text-decoration-none fs-6">
                                    <?= $l['si_so'] ?>
                                </a>
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="lop.php?sua=<?= urlencode($l['ma_lop']) ?>" class="btn btn-sm btn-light" title="Sửa">
                                    <i class="bi bi-pencil text-warning"></i>
                                </a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Xóa lớp này?')">
                                    <input type="hidden" name="action" value="xoa">
                                    <input type="hidden" name="ma_lop" value="<?= e($l['ma_lop']) ?>">
                                    <button class="btn btn-sm btn-light" title="Xóa"><i class="bi bi-trash text-danger"></i></button>
                                </form>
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
