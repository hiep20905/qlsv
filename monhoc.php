<?php
require_once 'includes/init.php';
require_admin();

// ===== XỬ LÝ FORM: thêm / sửa / xóa =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $ma_mh  = trim($_POST['ma_mh']);

    try {
        if ($action == 'them') {
            q("INSERT INTO mon_hoc (ma_mh, ten_mh, so_tin_chi) VALUES (?, ?, ?)",
              [$ma_mh, trim($_POST['ten_mh']), $_POST['so_tin_chi']]);
            flash("Đã thêm môn $ma_mh.");
        } elseif ($action == 'sua') {
            q("UPDATE mon_hoc SET ten_mh = ?, so_tin_chi = ? WHERE ma_mh = ?",
              [trim($_POST['ten_mh']), $_POST['so_tin_chi'], $ma_mh]);
            flash("Đã cập nhật môn $ma_mh.");
        } elseif ($action == 'xoa') {
            // Khóa ngoại RESTRICT: môn đã có điểm sẽ báo lỗi 1451
            q("DELETE FROM mon_hoc WHERE ma_mh = ?", [$ma_mh]);
            flash("Đã xóa môn $ma_mh.");
        }
    } catch (mysqli_sql_exception $ex) {
        flash(thong_bao_loi($ex), 'danger');
    }
    redirect('monhoc.php');
}

// ===== LẤY DỮ LIỆU ĐỂ HIỂN THỊ =====
$sua = null;
if (isset($_GET['sua'])) {
    $sua = q_one("SELECT * FROM mon_hoc WHERE ma_mh = ?", [$_GET['sua']]);
}

$ds_mon = q_all("SELECT m.*, COUNT(d.id) AS so_luot_hoc
                 FROM mon_hoc m LEFT JOIN diem d ON d.ma_mh = m.ma_mh
                 GROUP BY m.ma_mh, m.ten_mh, m.so_tin_chi
                 ORDER BY m.ma_mh");

$title = 'Quản lý môn học';
include 'includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Quản lý môn học</h4>
    <p class="text-secondary mb-0">Có <?= count($ds_mon) ?> môn học. Không thể xóa môn đã có điểm.</p>
</div>

<div class="row g-4">
    <!-- Form thêm / sửa -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-semibold">
                <i class="bi <?= $sua ? 'bi-pencil-square text-warning' : 'bi-plus-circle text-primary' ?> me-2"></i>
                <?= $sua ? 'Sửa môn ' . e($sua['ma_mh']) : 'Thêm môn học' ?>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="<?= $sua ? 'sua' : 'them' ?>">
                    <div class="mb-3">
                        <label class="form-label">Mã môn</label>
                        <input name="ma_mh" class="form-control" maxlength="10" required placeholder="VD: OOP"
                               value="<?= e($sua['ma_mh'] ?? '') ?>" <?= $sua ? 'readonly' : '' ?>>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tên môn</label>
                        <input name="ten_mh" class="form-control" maxlength="100" required value="<?= e($sua['ten_mh'] ?? '') ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Số tín chỉ</label>
                        <input type="number" name="so_tin_chi" class="form-control" min="1" max="10" required
                               value="<?= e($sua['so_tin_chi'] ?? 3) ?>">
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1">
                            <i class="bi <?= $sua ? 'bi-check-lg' : 'bi-plus-lg' ?> me-1"></i><?= $sua ? 'Cập nhật' : 'Thêm môn' ?>
                        </button>
                        <?php if ($sua): ?>
                            <a href="monhoc.php" class="btn btn-light">Hủy</a>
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
                        <tr><th class="ps-3">Môn học</th><th class="text-center">Tín chỉ</th><th class="text-center">Lượt học</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ds_mon as $m): ?>
                        <tr class="<?= ($sua['ma_mh'] ?? '') == $m['ma_mh'] ? 'table-warning' : '' ?>">
                            <td class="ps-3">
                                <div class="fw-semibold"><?= e($m['ten_mh']) ?></div>
                                <small class="text-secondary"><?= e($m['ma_mh']) ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis"><?= $m['so_tin_chi'] ?> TC</span>
                            </td>
                            <td class="text-center"><?= $m['so_luot_hoc'] ?></td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="monhoc.php?sua=<?= urlencode($m['ma_mh']) ?>" class="btn btn-sm btn-light" title="Sửa">
                                    <i class="bi bi-pencil text-warning"></i>
                                </a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Xóa môn học này?')">
                                    <input type="hidden" name="action" value="xoa">
                                    <input type="hidden" name="ma_mh" value="<?= e($m['ma_mh']) ?>">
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
