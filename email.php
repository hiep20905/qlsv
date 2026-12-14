<?php
require_once 'includes/init.php';
require_once 'includes/mailer.php';
require_admin();

// ===== XỬ LÝ CÁC NÚT GỬI =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'gui_bang_diem') {
        // Gửi bảng điểm cho các SV của lớp có điểm trong học kỳ đã chọn
        $ma_lop = $_POST['ma_lop'];
        $hoc_ky = trim($_POST['hoc_ky']);
        $ds = q_all("SELECT DISTINCT s.ma_sv
                     FROM sinhvien s JOIN diem d ON d.ma_sv = s.ma_sv
                     WHERE s.ma_lop = ? AND d.hoc_ky = ?", [$ma_lop, $hoc_ky]);

        $ok = $loi = $bo_qua = 0;
        foreach ($ds as $r) {
            // Chống gửi trùng: bỏ qua SV đã nhận thành công bảng điểm kỳ này
            if (!empty($_POST['bo_qua_da_gui'])) {
                $da_gui = q_one("SELECT id FROM email_log
                                 WHERE ma_sv = ? AND hoc_ky = ? AND trang_thai = 'thanh_cong' LIMIT 1",
                                [$r['ma_sv'], $hoc_ky]);
                if ($da_gui) {
                    $bo_qua++;
                    continue;
                }
            }
            gui_bang_diem($r['ma_sv'], $hoc_ky) ? $ok++ : $loi++;
        }
        flash("Gửi bảng điểm lớp $ma_lop kỳ $hoc_ky: $ok thành công, $loi lỗi, $bo_qua bỏ qua (đã gửi trước đó).",
              $loi ? 'warning' : 'success');
    } elseif ($action == 'gui_thu') {
        gui_mail_thu(trim($_POST['email']))
            ? flash('Đã gửi mail thử thành công.')
            : flash('Gửi mail thử thất bại, xem cột Lỗi trong nhật ký.', 'danger');
    } elseif ($action == 'gui_lai') {
        // Gửi lại 1 mail bị lỗi dựa vào dòng log
        $log = q_one("SELECT * FROM email_log WHERE id = ?", [$_POST['id']]);
        if ($log && $log['ma_sv'] && $log['hoc_ky']) {
            $kq = gui_bang_diem($log['ma_sv'], $log['hoc_ky']);
        } else {
            $kq = $log ? gui_mail_thu($log['email']) : false;
        }
        $kq ? flash('Gửi lại thành công.') : flash('Gửi lại vẫn thất bại.', 'danger');
    }
    redirect('email.php');
}

// ===== LẤY DỮ LIỆU =====
$ds_lop    = q_all("SELECT ma_lop FROM lop ORDER BY ma_lop");
$ds_hoc_ky = q_all("SELECT DISTINCT hoc_ky FROM diem ORDER BY hoc_ky DESC");

// Đếm số mail theo trạng thái để hiện trên nút lọc
$dem = q_one("SELECT COUNT(*) AS tat_ca,
                     SUM(trang_thai = 'thanh_cong') AS thanh_cong,
                     SUM(trang_thai = 'that_bai')   AS that_bai
              FROM email_log");

// Nhật ký: lọc theo trạng thái, lấy 100 dòng mới nhất
$loc = $_GET['trang_thai'] ?? '';
if ($loc != '') {
    $ds_log = q_all("SELECT * FROM email_log WHERE trang_thai = ? ORDER BY id DESC LIMIT 100", [$loc]);
} else {
    $ds_log = q_all("SELECT * FROM email_log ORDER BY id DESC LIMIT 100");
}

$title = 'Gửi mail';
include 'includes/header.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1">Gửi mail</h4>
    <p class="text-secondary mb-0">Gửi bảng điểm cho sinh viên và theo dõi nhật ký gửi.</p>
</div>

<?php if (SMTP_USER == ''): ?>
    <div class="alert alert-warning border-0 shadow-sm d-flex gap-2">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div>Chưa cấu hình SMTP trong <code>config.php</code>, mọi lần gửi sẽ thất bại (nhưng vẫn ghi nhật ký).</div>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <!-- Gửi bảng điểm -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px">
                        <i class="bi bi-send fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0">Gửi bảng điểm theo lớp</h6>
                        <small class="text-secondary">Mỗi sinh viên nhận bảng điểm của riêng mình</small>
                    </div>
                </div>
                <form method="post" onsubmit="return confirm('Gửi bảng điểm cho cả lớp?')">
                    <input type="hidden" name="action" value="gui_bang_diem">
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small text-secondary">Lớp</label>
                            <select name="ma_lop" class="form-select" required>
                                <?php foreach ($ds_lop as $l): ?>
                                    <option><?= e($l['ma_lop']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Học kỳ</label>
                            <select name="hoc_ky" class="form-select" required>
                                <?php foreach ($ds_hoc_ky as $h): ?>
                                    <option><?= e($h['hoc_ky']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-check form-switch my-3">
                        <input type="checkbox" name="bo_qua_da_gui" value="1" class="form-check-input" id="bo_qua" role="switch" checked>
                        <label class="form-check-label small" for="bo_qua">Bỏ qua sinh viên đã được gửi thành công kỳ này</label>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-send me-1"></i> Gửi bảng điểm</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Gửi thử -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 48px; height: 48px">
                        <i class="bi bi-envelope-check fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0">Gửi mail thử</h6>
                        <small class="text-secondary">Kiểm tra cấu hình SMTP</small>
                    </div>
                </div>
                <form method="post">
                    <input type="hidden" name="action" value="gui_thu">
                    <label class="form-label small text-secondary">Email nhận</label>
                    <input type="email" name="email" class="form-control mb-3" required placeholder="ban@gmail.com">
                    <button class="btn btn-outline-primary"><i class="bi bi-envelope-arrow-up me-1"></i> Gửi thử</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Nhật ký gửi mail -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold"><i class="bi bi-clock-history me-2"></i>Nhật ký gửi mail</span>
        <div class="btn-group btn-group-sm">
            <a href="email.php" class="btn btn-outline-secondary <?= $loc == '' ? 'active' : '' ?>">
                Tất cả <span class="badge text-bg-secondary"><?= (int) $dem['tat_ca'] ?></span>
            </a>
            <a href="email.php?trang_thai=thanh_cong" class="btn btn-outline-success <?= $loc == 'thanh_cong' ? 'active' : '' ?>">
                Thành công <span class="badge text-bg-success"><?= (int) $dem['thanh_cong'] ?></span>
            </a>
            <a href="email.php?trang_thai=that_bai" class="btn btn-outline-danger <?= $loc == 'that_bai' ? 'active' : '' ?>">
                Thất bại <span class="badge text-bg-danger"><?= (int) $dem['that_bai'] ?></span>
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-secondary">
                <tr><th class="ps-3">Thời gian</th><th>Người nhận</th><th>Tiêu đề</th><th>Trạng thái</th><th>Người gửi</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($ds_log as $g): ?>
                <tr>
                    <td class="ps-3 text-nowrap small">
                        <?= date('d/m/Y', strtotime($g['created_at'])) ?>
                        <div class="text-secondary"><?= date('H:i', strtotime($g['created_at'])) ?></div>
                    </td>
                    <td>
                        <div class="small"><?= e($g['email']) ?></div>
                        <?php if ($g['ma_sv']): ?>
                            <span class="badge bg-dark-subtle text-dark-emphasis"><?= e($g['ma_sv']) ?></span>
                        <?php else: ?>
                            <span class="badge bg-info-subtle text-info-emphasis">mail thử</span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e($g['tieu_de']) ?></td>
                    <td>
                        <?php if ($g['trang_thai'] == 'thanh_cong'): ?>
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis"><i class="bi bi-check-circle"></i> Thành công</span>
                        <?php else: ?>
                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis"><i class="bi bi-x-circle"></i> Thất bại</span>
                            <div class="small text-danger mt-1" style="max-width: 260px"><?= e($g['loi']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e($g['gui_boi']) ?></td>
                    <td class="text-end pe-3">
                        <?php // Chỉ gửi lại được mail bảng điểm hoặc mail thử (mail tài khoản không lưu mật khẩu nên không gửi lại được)
                        if ($g['trang_thai'] == 'that_bai' && ($g['hoc_ky'] || !$g['ma_sv'])): ?>
                            <form method="post">
                                <input type="hidden" name="action" value="gui_lai">
                                <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                <button class="btn btn-sm btn-light text-nowrap"><i class="bi bi-arrow-clockwise text-primary"></i> Gửi lại</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$ds_log): ?>
                <tr>
                    <td colspan="6" class="text-center text-secondary py-5">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i> Chưa có mail nào
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
