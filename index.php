<?php
require_once 'includes/init.php';
require_login();

// Sinh viên không có trang tổng quan -> chuyển sang trang cá nhân
if ($_SESSION['user']['role'] != 'admin') {
    redirect('sv.php');
}

// ----- Số liệu tổng -----
$tong = q_one("SELECT
    (SELECT COUNT(*) FROM sinhvien) AS so_sv,
    (SELECT COUNT(*) FROM lop)      AS so_lop,
    (SELECT COUNT(*) FROM mon_hoc)  AS so_mh,
    (SELECT COUNT(*) FROM email_log WHERE trang_thai = 'that_bai') AS mail_loi");

// ----- Sĩ số và giới tính theo lớp -----
$theo_lop = q_all("SELECT l.ma_lop, l.ten_lop, l.nganh,
        COUNT(s.ma_sv)            AS si_so,
        SUM(s.gioi_tinh = 'Nam')  AS nam,
        SUM(s.gioi_tinh = 'Nữ')   AS nu
    FROM lop l LEFT JOIN sinhvien s ON s.ma_lop = l.ma_lop
    GROUP BY l.ma_lop, l.ten_lop, l.nganh
    ORDER BY l.ma_lop");

// ----- Điểm trung bình và tỷ lệ đạt theo môn -----
$theo_mon = q_all("SELECT m.ma_mh, m.ten_mh,
        COUNT(d.id)                   AS so_luot,
        ROUND(AVG(d.diem_tong), 2)    AS diem_tb,
        SUM(d.diem_tong >= ?)         AS so_dat
    FROM mon_hoc m
    LEFT JOIN diem d ON d.ma_mh = m.ma_mh AND d.diem_tong IS NOT NULL
    GROUP BY m.ma_mh, m.ten_mh
    ORDER BY m.ma_mh", [DIEM_DAT]);

// ----- GPA tích lũy hệ 4 của từng SV -----
// Lấy toàn bộ điểm, gom theo SV, rồi tính bằng các hàm trong init.php (giống hệt trang sv.php)
$ds_diem = q_all("SELECT s.ma_sv, s.ho_ten, s.ma_lop, d.ma_mh, d.diem_tong, m.so_tin_chi
                  FROM diem d
                  JOIN mon_hoc m  ON m.ma_mh = d.ma_mh
                  JOIN sinhvien s ON s.ma_sv = d.ma_sv
                  WHERE d.diem_tong IS NOT NULL");

$diem_theo_sv = [];                       // ['SV001' => [dòng điểm, dòng điểm...], ...]
foreach ($ds_diem as $d) {
    $diem_theo_sv[$d['ma_sv']][] = $d;
}

$ds_gpa = [];
foreach ($diem_theo_sv as $ds) {
    $gpa = tinh_gpa(lan_hoc_cao_nhat($ds));   // môn học lại chỉ lấy lần điểm cao nhất
    $ds_gpa[] = [
        'ma_sv'  => $ds[0]['ma_sv'],
        'ho_ten' => $ds[0]['ho_ten'],
        'ma_lop' => $ds[0]['ma_lop'],
        'gpa4'   => $gpa['he4'],
        'gpa10'  => $gpa['he10'],
    ];
}

// Sắp xếp giảm dần theo GPA hệ 4 (toán tử <=> giống hàm so sánh trong std::sort của C++)
usort($ds_gpa, fn($a, $b) => $b['gpa4'] <=> $a['gpa4']);

$top_sv = array_slice($ds_gpa, 0, 5);
// Cảnh báo học vụ: GPA hệ 4 < GPA_CANH_BAO, xếp từ thấp lên
$canh_bao = array_reverse(array_filter($ds_gpa, fn($r) => $r['gpa4'] < GPA_CANH_BAO));

// 4 thẻ số liệu: [số, nhãn, icon, màu, link]
$the_so_lieu = [
    [$tong['so_sv'],    'Sinh viên',    'bi-people-fill',         'primary', 'sinhvien.php'],
    [$tong['so_lop'],   'Lớp học',      'bi-building-fill',       'success', 'lop.php'],
    [$tong['so_mh'],    'Môn học',      'bi-journal-bookmark-fill', 'info',  'monhoc.php'],
    [$tong['mail_loi'], 'Mail gửi lỗi', 'bi-envelope-exclamation-fill', 'danger', 'email.php?trang_thai=that_bai'],
];

$title = 'Tổng quan';
include 'includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Xin chào, <?= e($_SESSION['user']['username']) ?> 👋</h4>
    <p class="text-secondary mb-0">Tình hình đào tạo hôm nay, <?= date('d/m/Y') ?></p>
</div>

<!-- Thẻ số liệu -->
<div class="row g-3 mb-4">
    <?php foreach ($the_so_lieu as [$so, $nhan, $icon, $mau, $link]): ?>
        <div class="col-6 col-xl-3">
            <a href="<?= $link ?>" class="card border-0 shadow-sm h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-3 bg-<?= $mau ?>-subtle text-<?= $mau ?>"
                         style="width: 56px; height: 56px">
                        <i class="bi <?= $icon ?> fs-3"></i>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-body lh-1"><?= $so ?></div>
                        <div class="text-secondary small mt-1"><?= $nhan ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <!-- Kết quả theo môn -->
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 fw-semibold"><i class="bi bi-bar-chart-line text-primary me-2"></i>Kết quả theo môn</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-secondary">
                        <tr><th>Môn học</th><th class="text-center">Lượt học</th><th class="text-center">Điểm TB</th><th style="width: 35%">Tỷ lệ đạt</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($theo_mon as $r):
                        $ty_le = $r['so_luot'] ? round($r['so_dat'] * 100 / $r['so_luot']) : 0;
                        $mau   = $ty_le >= 80 ? 'success' : ($ty_le >= 50 ? 'warning' : 'danger'); ?>
                        <tr>
                            <td>
                                <div class="fw-medium"><?= e($r['ten_mh']) ?></div>
                                <small class="text-secondary"><?= e($r['ma_mh']) ?></small>
                            </td>
                            <td class="text-center"><?= $r['so_luot'] ?></td>
                            <td class="text-center">
                                <?php if ($r['diem_tb'] !== null): ?>
                                    <span class="badge rounded-pill text-bg-<?= mau_diem($r['diem_tb']) ?>"><?= $r['diem_tb'] ?></span>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['so_luot']): ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px">
                                            <div class="progress-bar bg-<?= $mau ?>" style="width: <?= $ty_le ?>%"></div>
                                        </div>
                                        <small class="fw-semibold" style="width: 40px"><?= $ty_le ?>%</small>
                                    </div>
                                <?php else: ?>
                                    <small class="text-secondary">Chưa có điểm</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sĩ số theo lớp -->
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 fw-semibold"><i class="bi bi-building text-success me-2"></i>Sĩ số theo lớp</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($theo_lop as $r): ?>
                    <li class="list-group-item d-flex align-items-center justify-content-between py-3">
                        <div>
                            <div class="fw-medium"><?= e($r['ma_lop']) ?> <small class="text-secondary fw-normal">· <?= e($r['nganh']) ?></small></div>
                            <small class="text-secondary">
                                <i class="bi bi-gender-male text-primary"></i> <?= (int) $r['nam'] ?> nam
                                <i class="bi bi-gender-female text-danger ms-2"></i> <?= (int) $r['nu'] ?> nữ
                            </small>
                        </div>
                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis fs-6"><?= $r['si_so'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Top sinh viên -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 fw-semibold"><i class="bi bi-trophy text-warning me-2"></i>Top 5 sinh viên (GPA tích lũy hệ 4)</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($top_sv as $i => $r): ?>
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <span class="badge rounded-pill <?= $i == 0 ? 'text-bg-warning' : 'bg-secondary-subtle text-secondary-emphasis' ?>">#<?= $i + 1 ?></span>
                        <a href="sv.php?ma_sv=<?= urlencode($r['ma_sv']) ?>" class="flex-grow-1 text-decoration-none text-body">
                            <div class="fw-medium"><?= e($r['ho_ten']) ?></div>
                            <small class="text-secondary"><?= e($r['ma_sv']) ?> · <?= e($r['ma_lop']) ?></small>
                        </a>
                        <div class="text-end">
                            <div class="fw-bold text-<?= mau_he4($r['gpa4']) ?>"><?= number_format($r['gpa4'], 2) ?></div>
                            <small class="text-secondary">hệ 10: <?= number_format($r['gpa10'], 2) ?></small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Cảnh báo học vụ -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-danger-subtle text-danger-emphasis py-3 fw-semibold">
                <i class="bi bi-exclamation-octagon me-2"></i>Cảnh báo học vụ (GPA hệ 4 &lt; <?= number_format(GPA_CANH_BAO, 1) ?>)
            </div>
            <ul class="list-group list-group-flush">
                <?php foreach ($canh_bao as $r): ?>
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <i class="bi bi-person-exclamation fs-4 text-danger"></i>
                        <a href="sv.php?ma_sv=<?= urlencode($r['ma_sv']) ?>" class="flex-grow-1 text-decoration-none text-body">
                            <div class="fw-medium"><?= e($r['ho_ten']) ?></div>
                            <small class="text-secondary"><?= e($r['ma_sv']) ?> · <?= e($r['ma_lop']) ?></small>
                        </a>
                        <span class="badge rounded-pill text-bg-danger"><?= number_format($r['gpa4'], 2) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if (!$canh_bao): ?>
                    <li class="list-group-item text-center text-secondary py-4">
                        <i class="bi bi-emoji-smile fs-3 d-block mb-1"></i> Không có sinh viên nào bị cảnh báo
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
