<?php
// Trang hồ sơ + bảng điểm của 1 sinh viên.
//  - Sinh viên đăng nhập: xem của chính mình, được sửa SĐT và địa chỉ.
//  - Admin: xem bất kỳ SV nào qua sv.php?ma_sv=...
require_once 'includes/init.php';
require_login();

$u = $_SESSION['user'];
$la_admin = ($u['role'] == 'admin');
$ma_sv = $la_admin ? ($_GET['ma_sv'] ?? '') : $u['ma_sv'];

// ===== SINH VIÊN CẬP NHẬT LIÊN HỆ =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$la_admin) {
    q("UPDATE sinhvien SET so_dt = ?, dia_chi = ? WHERE ma_sv = ?",
      [null_neu_rong($_POST['so_dt']), null_neu_rong($_POST['dia_chi']), $ma_sv]);
    flash('Đã cập nhật thông tin liên hệ.');
    redirect('sv.php');
}

// ===== LẤY DỮ LIỆU =====
$sv = q_one("SELECT s.*, l.ten_lop, l.nganh FROM sinhvien s JOIN lop l ON l.ma_lop = s.ma_lop WHERE s.ma_sv = ?", [$ma_sv]);
if (!$sv) {
    flash('Không tìm thấy sinh viên.', 'danger');
    redirect($la_admin ? 'sinhvien.php' : 'logout.php');
}

$ds_diem = q_all("SELECT d.*, m.ten_mh, m.so_tin_chi
                  FROM diem d JOIN mon_hoc m ON m.ma_mh = d.ma_mh
                  WHERE d.ma_sv = ?
                  ORDER BY d.hoc_ky, d.ma_mh", [$ma_sv]);

// Gom điểm theo học kỳ: ['2025-1' => [môn, môn...], '2025-2' => [...]]
$theo_hoc_ky = [];
foreach ($ds_diem as $d) {
    $theo_hoc_ky[$d['hoc_ky']][] = $d;
}

// ----- Kết quả TÍCH LŨY: môn học lại chỉ lấy lần có điểm cao nhất -----
// (các hàm tinh_gpa, lan_hoc_cao_nhat, xep_loai nằm trong includes/init.php)
$ds_tich_luy  = lan_hoc_cao_nhat($ds_diem);
$gpa_tich_luy = tinh_gpa($ds_tich_luy);              // ['he10' => ..., 'he4' => ...] hoặc null
$gpa4_tich_luy = $gpa_tich_luy['he4'] ?? null;

// Tín chỉ tích lũy = tổng tín chỉ các môn đã đạt
$tc_tich_luy = 0;
foreach ($ds_tich_luy as $d) {
    if ($d['diem_tong'] >= DIEM_DAT) {
        $tc_tich_luy += $d['so_tin_chi'];
    }
}

// 3 thẻ kết quả: [giá trị, nhãn, dòng phụ, icon, màu]
$the_ket_qua = [
    [$gpa_tich_luy ? number_format($gpa_tich_luy['he4'], 2) : '—', 'GPA tích lũy (hệ 4)',
        $gpa_tich_luy ? 'Hệ 10: ' . number_format($gpa_tich_luy['he10'], 2) : '', 'bi-graph-up-arrow', mau_he4($gpa4_tich_luy)],
    [$tc_tich_luy, 'Tín chỉ tích lũy', 'Chỉ tính môn đạt', 'bi-stack', 'info'],
    [xep_loai($gpa4_tich_luy), 'Xếp loại học lực', 'Theo GPA hệ 4', 'bi-award', 'warning'],
];

$title = $la_admin ? 'Hồ sơ sinh viên' : 'Hồ sơ của tôi';
include 'includes/header.php';
?>

<?php if ($la_admin): ?>
    <a href="sinhvien.php" class="btn btn-light btn-sm mb-3"><i class="bi bi-arrow-left me-1"></i> Danh sách sinh viên</a>
<?php endif; ?>

<div class="row g-4">
    <!-- ===== CỘT TRÁI: thông tin cá nhân ===== -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-center p-4">
                <div class="rounded-circle bg-primary text-white fw-bold d-inline-flex align-items-center justify-content-center mb-3 fs-1"
                     style="width: 96px; height: 96px"><?= e(chu_cai_dau($sv['ho_ten'])) ?></div>
                <h5 class="fw-bold mb-1"><?= e($sv['ho_ten']) ?></h5>
                <div class="text-secondary mb-2"><?= e($sv['ma_sv']) ?></div>
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis"><?= e($sv['ma_lop']) ?> · <?= e($sv['nganh']) ?></span>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex gap-3 py-3">
                    <i class="bi bi-calendar-event text-secondary"></i>
                    <span class="text-secondary">Ngày sinh</span>
                    <span class="ms-auto fw-medium"><?= $sv['ngay_sinh'] ? date('d/m/Y', strtotime($sv['ngay_sinh'])) : '—' ?></span>
                </li>
                <li class="list-group-item d-flex gap-3 py-3">
                    <i class="bi bi-gender-ambiguous text-secondary"></i>
                    <span class="text-secondary">Giới tính</span>
                    <span class="ms-auto fw-medium"><?= e($sv['gioi_tinh']) ?></span>
                </li>
                <li class="list-group-item d-flex gap-3 py-3">
                    <i class="bi bi-building text-secondary"></i>
                    <span class="text-secondary">Lớp</span>
                    <span class="ms-auto fw-medium text-end"><?= e($sv['ten_lop']) ?></span>
                </li>
                <li class="list-group-item d-flex gap-3 py-3">
                    <i class="bi bi-envelope text-secondary"></i>
                    <span class="text-secondary">Email</span>
                    <span class="ms-auto fw-medium text-break text-end"><?= e($sv['email']) ?></span>
                </li>
                <?php if ($la_admin): ?>
                    <li class="list-group-item d-flex gap-3 py-3">
                        <i class="bi bi-phone text-secondary"></i>
                        <span class="text-secondary">SĐT</span>
                        <span class="ms-auto fw-medium"><?= e($sv['so_dt'] ?? '—') ?></span>
                    </li>
                    <li class="list-group-item d-flex gap-3 py-3">
                        <i class="bi bi-geo-alt text-secondary"></i>
                        <span class="text-secondary">Địa chỉ</span>
                        <span class="ms-auto fw-medium text-end"><?= e($sv['dia_chi'] ?? '—') ?></span>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <?php if (!$la_admin): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-semibold"><i class="bi bi-telephone text-primary me-2"></i>Cập nhật liên hệ</div>
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Số điện thoại</label>
                        <input name="so_dt" class="form-control" maxlength="15" value="<?= e($sv['so_dt']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Địa chỉ</label>
                        <input name="dia_chi" class="form-control" maxlength="200" value="<?= e($sv['dia_chi']) ?>">
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i> Lưu</button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== CỘT PHẢI: kết quả học tập ===== -->
    <div class="col-lg-8">
        <div class="row g-3 mb-4">
            <?php foreach ($the_ket_qua as [$gia_tri, $nhan, $dong_phu, $icon, $mau]): ?>
                <div class="col-sm-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-<?= $mau ?>-subtle text-<?= $mau ?> d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 48px; height: 48px">
                                <i class="bi <?= $icon ?> fs-4"></i>
                            </div>
                            <div>
                                <div class="fs-4 fw-bold lh-1"><?= $gia_tri ?></div>
                                <div class="small text-secondary"><?= $nhan ?></div>
                                <div class="small text-body-tertiary"><?= $dong_phu ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!$theo_hoc_ky): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center text-secondary py-5">
                    <i class="bi bi-journal-x fs-1 d-block mb-2"></i> Chưa có điểm.
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($theo_hoc_ky as $hoc_ky => $ds): $gpa = tinh_gpa($ds); ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="fw-semibold"><i class="bi bi-calendar3 text-primary me-2"></i>Học kỳ <?= e($hoc_ky) ?></span>
                    <?php if ($gpa): ?>
                        <span class="small">
                            GPA kỳ: <span class="badge rounded-pill text-bg-<?= mau_he4($gpa['he4']) ?> fs-6"><?= number_format($gpa['he4'], 2) ?></span>
                            <span class="text-secondary">/ 4 · hệ 10: <?= number_format($gpa['he10'], 2) ?> · <?= xep_loai($gpa['he4']) ?></span>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th class="ps-3">Môn học</th><th class="text-center">TC</th>
                                <th class="text-center">CC</th><th class="text-center">GK</th><th class="text-center">CK</th>
                                <th class="text-center">Hệ 10</th><th class="text-center">Chữ</th><th class="text-center">Hệ 4</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ds as $d): $qd = quy_doi_diem($d['diem_tong']); ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-medium"><?= e($d['ten_mh']) ?></div>
                                    <small class="text-secondary"><?= e($d['ma_mh']) ?></small>
                                </td>
                                <td class="text-center"><?= $d['so_tin_chi'] ?></td>
                                <td class="text-center"><?= $d['diem_chuyen_can'] ?? '—' ?></td>
                                <td class="text-center"><?= $d['diem_giua_ky'] ?? '—' ?></td>
                                <td class="text-center"><?= $d['diem_cuoi_ky'] ?? '—' ?></td>
                                <td class="text-center fw-semibold"><?= $d['diem_tong'] ?? '—' ?></td>
                                <td class="text-center">
                                    <?php if ($qd): ?>
                                        <span class="badge text-bg-<?= mau_he4($qd['he4']) ?> fs-6" style="min-width: 36px"><?= $qd['chu'] ?></span>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <td class="text-center fw-bold"><?= $qd ? number_format($qd['he4'], 1) : '—' ?></td>
                                <td class="pe-3">
                                    <?php if ($d['diem_tong'] !== null && $d['diem_tong'] < DIEM_DAT): ?>
                                        <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Học lại</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
