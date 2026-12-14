<?php
// File này được require ở đầu MỌI trang: mở session, kết nối CSDL, khai báo hàm dùng chung.
require_once __DIR__ . '/../config.php';

session_start();

// Lỗi SQL sẽ ném ra mysqli_sql_exception -> dùng try/catch để báo lỗi thân thiện
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    // Không kết nối được CSDL -> dừng và báo lỗi dễ hiểu
    die('<h3>Không kết nối được MySQL</h3><p>' . htmlspecialchars($ex->getMessage())
        . '</p><p>Kiểm tra DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME trong <b>config.php</b>'
        . ' và đã import <b>database.sql</b> chưa.</p>');
}

// ---------- Hàm làm việc với CSDL ----------

// Chạy câu SQL có dấu ? (prepared statement) để chống SQL injection.
// Ví dụ: q("DELETE FROM lop WHERE ma_lop = ?", [$ma_lop]);
function q($sql, $params = [])
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($params) {
        // Truyền tất cả dưới dạng chuỗi 's', MySQL tự đổi kiểu. Giá trị null sẽ thành NULL.
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    return $stmt;
}

// Lấy nhiều dòng -> mảng các mảng kết hợp
function q_all($sql, $params = [])
{
    return q($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Lấy 1 dòng -> mảng kết hợp, hoặc null nếu không có
function q_one($sql, $params = [])
{
    return q($sql, $params)->get_result()->fetch_assoc();
}

// Đổi mã lỗi MySQL thành câu thông báo dễ hiểu
function thong_bao_loi($ex)
{
    switch ($ex->getCode()) {
        case 1062: return 'Dữ liệu bị trùng (mã, email hoặc username đã tồn tại).';
        case 1451: return 'Không thể xóa vì đang có dữ liệu khác liên quan.';
        case 1452: return 'Mã tham chiếu không tồn tại.';
        case 3819:              // MySQL
        case 4025: return 'Giá trị không hợp lệ (vi phạm ràng buộc CHECK).';   // MariaDB
        default:   return 'Lỗi CSDL: ' . $ex->getMessage();
    }
}

// ---------- Hàm tiện ích ----------

// In ra HTML an toàn (chống XSS). Luôn dùng e() khi in dữ liệu người dùng nhập.
function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header("Location: $url");
    exit;
}

// Lưu thông báo vào session, trang sau sẽ hiển thị (xem includes/header.php)
function flash($msg, $type = 'success')
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

// Chuỗi rỗng -> null (dùng cho cột cho phép NULL như ngay_sinh, điểm...)
function null_neu_rong($s)
{
    $s = trim((string) $s);
    return $s === '' ? null : $s;
}

// Mật khẩu mặc định khi TẠO tài khoản mới (người dùng bị bắt đổi ở lần đăng nhập đầu)
const MAT_KHAU_MAC_DINH = '123456';

// Mật khẩu ngẫu nhiên 8 ký tự (dùng khi RESET mật khẩu)
function mat_khau_ngau_nhien()
{
    return bin2hex(random_bytes(4));
}

// ---------- Hàm hỗ trợ hiển thị ----------

// Chữ cái đầu của tên (từ cuối trong họ tên) để làm avatar: "Nguyễn Văn An" -> "A"
function chu_cai_dau($ho_ten)
{
    $cac_tu = explode(' ', trim($ho_ten));
    return mb_strtoupper(mb_substr(end($cac_tu), 0, 1));
}

// ---------- Quy đổi điểm và tính GPA ----------

// Bảng quy đổi điểm hệ 10 -> điểm chữ -> điểm hệ 4 (quy chế đào tạo tín chỉ).
// Mỗi dòng: [điểm hệ 10 tối thiểu, điểm chữ, điểm hệ 4]. Trường dùng mốc khác thì chỉ sửa ở đây.
const BANG_QUY_DOI = [
    [8.5, 'A',  4.0],
    [8.0, 'B+', 3.5],
    [7.0, 'B',  3.0],
    [6.5, 'C+', 2.5],
    [5.5, 'C',  2.0],
    [5.0, 'D+', 1.5],
    [4.0, 'D',  1.0],
    [0,   'F',  0.0],
];

// GPA hệ 4 dưới mức này thì bị cảnh báo học vụ
const GPA_CANH_BAO = 2.0;

// Đổi điểm hệ 10 -> ['chu' => 'B+', 'he4' => 3.5]. Chưa có điểm thì trả về null.
function quy_doi_diem($diem)
{
    if ($diem === null) return null;
    foreach (BANG_QUY_DOI as [$toi_thieu, $chu, $he4]) {
        if ($diem >= $toi_thieu) {
            return ['chu' => $chu, 'he4' => $he4];
        }
    }
}

// GPA = tổng(điểm × tín chỉ) / tổng tín chỉ, tính cả hệ 10 và hệ 4.
// Bỏ qua môn chưa có điểm tổng. Trả về ['he10' => 7.12, 'he4' => 2.85] hoặc null.
function tinh_gpa($ds)
{
    $tong_10 = 0;
    $tong_4  = 0;
    $tong_tc = 0;
    foreach ($ds as $d) {
        if ($d['diem_tong'] === null) continue;
        $tong_10 += $d['diem_tong'] * $d['so_tin_chi'];
        $tong_4  += quy_doi_diem($d['diem_tong'])['he4'] * $d['so_tin_chi'];
        $tong_tc += $d['so_tin_chi'];
    }
    if ($tong_tc == 0) return null;
    return ['he10' => round($tong_10 / $tong_tc, 2), 'he4' => round($tong_4 / $tong_tc, 2)];
}

// Môn học lại nhiều lần thì chỉ giữ lần có điểm tổng cao nhất (dùng khi tính GPA / tín chỉ tích lũy)
function lan_hoc_cao_nhat($ds)
{
    $theo_mon = [];
    foreach ($ds as $d) {
        if ($d['diem_tong'] === null) continue;
        $mh = $d['ma_mh'];
        if (!isset($theo_mon[$mh]) || $d['diem_tong'] > $theo_mon[$mh]['diem_tong']) {
            $theo_mon[$mh] = $d;
        }
    }
    return array_values($theo_mon);
}

// Xếp loại học lực theo GPA hệ 4
function xep_loai($gpa4)
{
    if ($gpa4 === null) return '—';
    if ($gpa4 >= 3.6) return 'Xuất sắc';
    if ($gpa4 >= 3.2) return 'Giỏi';
    if ($gpa4 >= 2.5) return 'Khá';
    if ($gpa4 >= 2.0) return 'Trung bình';
    if ($gpa4 >= 1.0) return 'Yếu';
    return 'Kém';
}

// Màu Bootstrap theo điểm hệ 4: A, B+ = xanh lá; B..C = xanh dương; D+, D = vàng; F = đỏ
function mau_he4($he4)
{
    if ($he4 === null) return 'secondary';
    if ($he4 >= 3.5)   return 'success';
    if ($he4 >= 2.0)   return 'primary';
    if ($he4 >= 1.0)   return 'warning';
    return 'danger';
}

// Màu theo điểm hệ 10 (đổi sang hệ 4 rồi lấy màu như trên)
function mau_diem($diem)
{
    return $diem === null ? 'secondary' : mau_he4(quy_doi_diem($diem)['he4']);
}

// ---------- Kiểm tra đăng nhập / phân quyền ----------

function require_login()
{
    if (empty($_SESSION['user'])) {
        redirect('login.php');
    }
    // Tài khoản bị đánh dấu doi_mat_khau = 1 thì phải đổi mật khẩu trước
    if ($_SESSION['user']['doi_mat_khau'] && basename($_SERVER['PHP_SELF']) != 'doi_mat_khau.php') {
        redirect('doi_mat_khau.php');
    }
}

function require_admin()
{
    require_login();
    if ($_SESSION['user']['role'] != 'admin') {
        redirect('sv.php');
    }
}
