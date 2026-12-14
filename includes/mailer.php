<?php
// Các hàm gửi email. Viết bằng PHP thuần, không cần cài thư viện (PHPMailer...).
// Cần bật extension=openssl trong php.ini (XAMPP bật sẵn).

/**
 * Gửi 1 email HTML qua SMTP (SSL, cổng 465).
 * Trả về true nếu gửi được, ngược lại trả về chuỗi mô tả lỗi.
 */
function smtp_send($to, $subject, $html)
{
    if (SMTP_USER == '' || SMTP_PASS == '') {
        return 'Chưa cấu hình SMTP_USER / SMTP_PASS trong config.php';
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return "Email người nhận không hợp lệ: $to";
    }

    $fp = @stream_socket_client('ssl://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 15);
    if (!$fp) {
        return "Không kết nối được máy chủ SMTP: $errstr";
    }
    stream_set_timeout($fp, 15);

    // Gửi 1 lệnh tới server rồi đọc phản hồi; nếu mã phản hồi khác $ma_mong_doi thì báo lỗi
    $gui_lenh = function ($lenh, $ma_mong_doi) use ($fp) {
        if ($lenh !== null) {
            fwrite($fp, $lenh . "\r\n");
        }
        $phan_hoi = '';
        while (($dong = fgets($fp, 515)) !== false) {
            $phan_hoi .= $dong;
            if (isset($dong[3]) && $dong[3] == ' ') {   // "250 OK" -> dòng cuối; "250-..." -> còn dòng nữa
                break;
            }
        }
        if (substr($phan_hoi, 0, 3) != $ma_mong_doi) {
            throw new Exception(trim($phan_hoi) ?: 'Máy chủ không phản hồi');
        }
    };

    try {
        $gui_lenh(null, '220');                          // lời chào của server
        $gui_lenh('EHLO localhost', '250');
        $gui_lenh('AUTH LOGIN', '334');
        $gui_lenh(base64_encode(SMTP_USER), '334');
        $gui_lenh(base64_encode(SMTP_PASS), '235');      // 235 = đăng nhập thành công
        $gui_lenh('MAIL FROM:<' . SMTP_USER . '>', '250');
        $gui_lenh("RCPT TO:<$to>", '250');
        $gui_lenh('DATA', '354');

        // Tiêu đề và tên người gửi có dấu tiếng Việt -> mã hóa dạng =?UTF-8?B?...?=
        $noi_dung = 'From: =?UTF-8?B?' . base64_encode(SMTP_FROM_NAME) . '?= <' . SMTP_USER . ">\r\n"
                  . "To: <$to>\r\n"
                  . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
                  . 'Date: ' . date('r') . "\r\n"
                  . "MIME-Version: 1.0\r\n"
                  . "Content-Type: text/html; charset=UTF-8\r\n"
                  . "Content-Transfer-Encoding: base64\r\n"
                  . "\r\n"
                  . chunk_split(base64_encode($html))
                  . '.';                                   // dòng chỉ có dấu "." = kết thúc thư
        $gui_lenh($noi_dung, '250');
        $gui_lenh('QUIT', '221');
        fclose($fp);
        return true;
    } catch (Exception $ex) {
        fclose($fp);
        return 'SMTP: ' . $ex->getMessage();
    }
}

/**
 * Gửi mail rồi ghi kết quả vào bảng email_log.
 * Trả về true/false.
 */
function gui_va_ghi_log($ma_sv, $email, $tieu_de, $html, $hoc_ky = null)
{
    $kq = smtp_send($email, $tieu_de, $html);
    $thanh_cong = ($kq === true);

    q("INSERT INTO email_log (ma_sv, email, tieu_de, hoc_ky, trang_thai, loi, gui_boi)
       VALUES (?, ?, ?, ?, ?, ?, ?)", [
        $ma_sv,
        $email,
        $tieu_de,
        $hoc_ky,
        $thanh_cong ? 'thanh_cong' : 'that_bai',
        $thanh_cong ? null : mb_substr($kq, 0, 500),
        $_SESSION['user']['username'] ?? null,
    ]);
    return $thanh_cong;
}

// Gửi bảng điểm 1 học kỳ cho 1 sinh viên
function gui_bang_diem($ma_sv, $hoc_ky)
{
    $sv = q_one("SELECT * FROM sinhvien WHERE ma_sv = ?", [$ma_sv]);
    if (!$sv) {
        return false;
    }
    $ds = q_all("SELECT m.ten_mh, m.so_tin_chi, d.*
                 FROM diem d JOIN mon_hoc m ON m.ma_mh = d.ma_mh
                 WHERE d.ma_sv = ? AND d.hoc_ky = ?
                 ORDER BY m.ten_mh", [$ma_sv, $hoc_ky]);

    $dong = '';
    foreach ($ds as $d) {
        $qd = quy_doi_diem($d['diem_tong']);    // điểm chữ + hệ 4 (null nếu chưa đủ điểm)
        $dong .= '<tr><td>' . e($d['ten_mh']) . '</td><td>' . $d['so_tin_chi'] . '</td>'
               . '<td>' . $d['diem_chuyen_can'] . '</td><td>' . $d['diem_giua_ky'] . '</td>'
               . '<td>' . $d['diem_cuoi_ky'] . '</td><td><b>' . $d['diem_tong'] . '</b></td>'
               . '<td><b>' . ($qd['chu'] ?? '') . '</b></td><td>' . ($qd ? number_format($qd['he4'], 1) : '') . '</td></tr>';
    }

    $gpa = tinh_gpa($ds);
    $dong_gpa = $gpa
        ? '<p>GPA học kỳ: <b>' . number_format($gpa['he4'], 2) . '</b> / 4 (hệ 10: ' . number_format($gpa['he10'], 2)
          . ') - Xếp loại: <b>' . xep_loai($gpa['he4']) . '</b></p>'
        : '';

    $html = '<p>Chào ' . e($sv['ho_ten']) . ' (' . e($ma_sv) . '),</p>'
          . '<p>Đây là bảng điểm học kỳ <b>' . e($hoc_ky) . '</b> của bạn:</p>'
          . '<table border="1" cellpadding="6" cellspacing="0">'
          . '<tr><th>Môn học</th><th>TC</th><th>Chuyên cần</th><th>Giữa kỳ</th><th>Cuối kỳ</th>'
          . '<th>Hệ 10</th><th>Chữ</th><th>Hệ 4</th></tr>'
          . $dong . '</table>' . $dong_gpa;

    return gui_va_ghi_log($ma_sv, $sv['email'], "Bảng điểm học kỳ $hoc_ky", $html, $hoc_ky);
}

// Gửi thông tin tài khoản cho sinh viên mới / khi reset mật khẩu
function gui_tai_khoan($ma_sv, $email, $username, $mat_khau)
{
    $html = '<p>Tài khoản đăng nhập hệ thống quản lý sinh viên của bạn:</p>'
          . '<p>Tên đăng nhập: <b>' . e($username) . '</b><br>Mật khẩu: <b>' . e($mat_khau) . '</b></p>'
          . '<p>Bạn sẽ được yêu cầu đổi mật khẩu ở lần đăng nhập đầu tiên.</p>';
    return gui_va_ghi_log($ma_sv, $email, 'Thông tin tài khoản', $html);
}

// Gửi mail thử để kiểm tra cấu hình SMTP (ma_sv = NULL)
function gui_mail_thu($email)
{
    $html = '<p>Đây là email thử từ hệ thống quản lý sinh viên. Cấu hình SMTP hoạt động tốt!</p>';
    return gui_va_ghi_log(null, $email, 'Email thử', $html);
}
