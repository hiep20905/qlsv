<?php
// Mỗi giá trị đọc từ biến môi trường trước (dùng khi chạy trong Codespaces / Docker),
// không có thì lấy giá trị mặc định bên phải (dùng khi chạy bằng XAMPP).
function cau_hinh($ten, $mac_dinh)
{
    $v = getenv($ten);
    return ($v === false || $v === '') ? $mac_dinh : $v;
}

// ===== Kết nối MySQL =====
define('DB_HOST', cau_hinh('DB_HOST', 'localhost'));
define('DB_PORT', (int) cau_hinh('DB_PORT', 3306));
define('DB_USER', cau_hinh('DB_USER', 'qlsv'));      // tài khoản MySQL riêng cho web
define('DB_PASS', cau_hinh('DB_PASS', 'qlsv123'));
define('DB_NAME', cau_hinh('DB_NAME', 'qlsv_db'));

// ===== Gửi mail qua Gmail SMTP =====
// SMTP_PASS là "Mật khẩu ứng dụng" (App Password) 16 ký tự của Gmail,
// KHÔNG phải mật khẩu đăng nhập Gmail. Để trống thì mail sẽ báo lỗi và vẫn ghi log.
// Nếu đưa code lên GitHub: KHÔNG điền mật khẩu vào đây, hãy đặt SMTP_USER / SMTP_PASS
// trong Codespaces secrets (xem README.md).
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_USER', cau_hinh('SMTP_USER', ''));      // vd: tenban@gmail.com
define('SMTP_PASS', cau_hinh('SMTP_PASS', ''));
define('SMTP_FROM_NAME', 'Phòng Đào tạo');

// Điểm tổng >= DIEM_DAT thì môn được tính là đạt (thang 10)
define('DIEM_DAT', 4.0);
