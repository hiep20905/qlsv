<?php
require_once 'includes/init.php';
require_admin();

// Ba điều kiện để mở bảng nhập điểm: lớp + môn + học kỳ (nhận từ URL)
$ma_lop = $_GET['ma_lop'] ?? '';
$ma_mh  = $_GET['ma_mh'] ?? '';
$hoc_ky = trim($_GET['hoc_ky'] ?? '');
$url_quay_lai = 'diem.php?' . http_build_query(['ma_lop' => $ma_lop, 'ma_mh' => $ma_mh, 'hoc_ky' => $hoc_ky]);

// ===== LƯU ĐIỂM CẢ LỚP =====
// Form gửi lên 3 mảng: cc[ma_sv], gk[ma_sv], ck[ma_sv]
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $conn->begin_transaction();
        foreach ($_POST['cc'] ?? [] as $ma_sv => $cc) {
            $cc = null_neu_rong($cc);
            $gk = null_neu_rong($_POST['gk'][$ma_sv]);
            $ck = null_neu_rong($_POST['ck'][$ma_sv]);

            if ($cc === null && $gk === null && $ck === null) {
                // Để trống cả 3 ô -> xóa điểm (nếu có)
                q("DELETE FROM diem WHERE ma_sv = ? AND ma_mh = ? AND hoc_ky = ?", [$ma_sv, $ma_mh, $hoc_ky]);
            } else {
                // Chưa có thì thêm, đã có (trùng UNIQUE ma_sv+ma_mh+hoc_ky) thì cập nhật
                q("INSERT INTO diem (ma_sv, ma_mh, hoc_ky, diem_chuyen_can, diem_giua_ky, diem_cuoi_ky)
                   VALUES (?, ?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE
                       diem_chuyen_can = VALUES(diem_chuyen_can),
                       diem_giua_ky    = VALUES(diem_giua_ky),
                       diem_cuoi_ky    = VALUES(diem_cuoi_ky)",
                  [$ma_sv, $ma_mh, $hoc_ky, $cc, $gk, $ck]);
            }
        }
        $conn->commit();
        flash('Đã lưu điểm.');
    } catch (mysqli_sql_exception $ex) {
        $conn->rollback();
        flash(thong_bao_loi($ex), 'danger');
    }
    redirect($url_quay_lai);
}

// ===== LẤY DỮ LIỆU =====
$ds_lop    = q_all("SELECT ma_lop, ten_lop FROM lop ORDER BY ma_lop");
$ds_mon    = q_all("SELECT ma_mh, ten_mh FROM mon_hoc ORDER BY ma_mh");
$ds_hoc_ky = q_all("SELECT DISTINCT hoc_ky FROM diem ORDER BY hoc_ky DESC");   // gợi ý học kỳ đã có

// Đủ 3 điều kiện thì lấy danh sách SV của lớp kèm điểm môn đó (LEFT JOIN: SV chưa có điểm vẫn hiện)
$ds_sv = [];
if ($ma_lop && $ma_mh && $hoc_ky) {
    $ds_sv = q_all("SELECT s.ma_sv, s.ho_ten, d.diem_chuyen_can, d.diem_giua_ky, d.diem_cuoi_ky, d.diem_tong
                    FROM sinhvien s
                    LEFT JOIN diem d ON d.ma_sv = s.ma_sv AND d.ma_mh = ? AND d.hoc_ky = ?
                    WHERE s.ma_lop = ?
                    ORDER BY s.ma_sv", [$ma_mh, $hoc_ky, $ma_lop]);
}

// Thống kê nhanh của bảng điểm đang xem
$so_co_diem = 0;
$so_dat = 0;
foreach ($ds_sv as $s) {
    if ($s['diem_tong'] !== null) {
        $so_co_diem++;
        if ($s['diem_tong'] >= DIEM_DAT) $so_dat++;
    }
}

$title = 'Nhập điểm';
include 'includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Nhập điểm theo lớp</h4>
    <p class="text-secondary mb-0">Chọn lớp, môn học và học kỳ để nhập điểm cho cả lớp.</p>
</div>

<!-- Chọn lớp / môn / học kỳ -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-secondary"><i class="bi bi-building me-1"></i>Lớp</label>
                <select name="ma_lop" class="form-select" required>
                    <option value="">-- Chọn lớp --</option>
                    <?php foreach ($ds_lop as $l): ?>
                        <option value="<?= e($l['ma_lop']) ?>" <?= $ma_lop == $l['ma_lop'] ? 'selected' : '' ?>><?= e($l['ma_lop']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-secondary"><i class="bi bi-journal-bookmark me-1"></i>Môn học</label>
                <select name="ma_mh" class="form-select" required>
                    <option value="">-- Chọn môn --</option>
                    <?php foreach ($ds_mon as $m): ?>
                        <option value="<?= e($m['ma_mh']) ?>" <?= $ma_mh == $m['ma_mh'] ? 'selected' : '' ?>><?= e($m['ma_mh'] . ' - ' . $m['ten_mh']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary"><i class="bi bi-calendar3 me-1"></i>Học kỳ (vd: 2025-1)</label>
                <input name="hoc_ky" class="form-control" list="ds_hoc_ky" required maxlength="10"
                       pattern="\d{4}-[1-3]" title="Dạng năm-kỳ, ví dụ 2025-1" value="<?= e($hoc_ky) ?>">
                <datalist id="ds_hoc_ky">
                    <?php foreach ($ds_hoc_ky as $h): ?>
                        <option value="<?= e($h['hoc_ky']) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100"><i class="bi bi-arrow-right-circle me-1"></i>Xem</button>
            </div>
        </form>
    </div>
</div>

<?php if (!$ma_lop || !$ma_mh || !$hoc_ky): ?>
    <div class="text-center text-secondary py-5">
        <i class="bi bi-ui-checks-grid display-4 d-block mb-3"></i>
        Chọn đủ lớp, môn học và học kỳ ở trên để bắt đầu nhập điểm.
    </div>
<?php elseif (!$ds_sv): ?>
    <div class="alert alert-info border-0 shadow-sm"><i class="bi bi-info-circle me-2"></i>Lớp này chưa có sinh viên.</div>
<?php else: ?>
    <!-- Thống kê nhanh -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <span class="badge rounded-pill bg-white text-body border px-3 py-2"><i class="bi bi-people me-1"></i><?= count($ds_sv) ?> sinh viên</span>
        <span class="badge rounded-pill bg-white text-body border px-3 py-2"><i class="bi bi-pencil me-1"></i><?= $so_co_diem ?> đã có điểm tổng</span>
        <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2"><i class="bi bi-check-circle me-1"></i><?= $so_dat ?> đạt</span>
        <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis px-3 py-2"><i class="bi bi-x-circle me-1"></i><?= $so_co_diem - $so_dat ?> không đạt</span>
    </div>

    <!-- Bảng nhập điểm: mỗi SV 3 ô, tên ô dạng cc[SV001] để PHP nhận được mảng -->
    <form method="post">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light small text-secondary">
                        <tr>
                            <th class="ps-3">Sinh viên</th>
                            <th class="text-center" style="width: 130px">Chuyên cần <span class="fw-normal">(10%)</span></th>
                            <th class="text-center" style="width: 130px">Giữa kỳ <span class="fw-normal">(30%)</span></th>
                            <th class="text-center" style="width: 130px">Cuối kỳ <span class="fw-normal">(60%)</span></th>
                            <th class="text-center">Tổng (hệ 10)</th>
                            <th class="text-center">Chữ / Hệ 4</th>
                            <th class="text-center">Kết quả</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ds_sv as $s): $ma = e($s['ma_sv']); ?>
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold"><?= e($s['ho_ten']) ?></div>
                                <small class="text-secondary"><?= $ma ?></small>
                            </td>
                            <td><input type="number" name="cc[<?= $ma ?>]" class="form-control text-center" min="0" max="10" step="0.01" value="<?= $s['diem_chuyen_can'] ?>"></td>
                            <td><input type="number" name="gk[<?= $ma ?>]" class="form-control text-center" min="0" max="10" step="0.01" value="<?= $s['diem_giua_ky'] ?>"></td>
                            <td><input type="number" name="ck[<?= $ma ?>]" class="form-control text-center" min="0" max="10" step="0.01" value="<?= $s['diem_cuoi_ky'] ?>"></td>
                            <td class="text-center">
                                <?php if ($s['diem_tong'] !== null): ?>
                                    <span class="fs-5 fw-bold text-<?= mau_diem($s['diem_tong']) ?>"><?= $s['diem_tong'] ?></span>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if ($qd = quy_doi_diem($s['diem_tong'])): ?>
                                    <span class="badge text-bg-<?= mau_he4($qd['he4']) ?> fs-6" style="min-width: 36px"><?= $qd['chu'] ?></span>
                                    <span class="fw-semibold ms-1"><?= number_format($qd['he4'], 1) ?></span>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($s['diem_tong'] === null): ?>
                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">Chưa đủ điểm</span>
                                <?php elseif ($s['diem_tong'] >= DIEM_DAT): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><i class="bi bi-check-lg"></i> Đạt</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis"><i class="bi bi-x-lg"></i> Không đạt</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                <small class="text-secondary">
                    <i class="bi bi-info-circle me-1"></i>Để trống cả 3 ô = xóa điểm của sinh viên đó. Điểm tổng do CSDL tự tính.
                </small>
                <button class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Lưu điểm</button>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
