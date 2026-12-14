# QLSV - Hệ thống quản lý sinh viên (PHP + MySQL)

Tài khoản mẫu: `admin` / `admin123` · sinh viên `SV001`..`SV007` / `123456`

## Cách 1: Chạy trên GitHub Codespaces (không cần cài gì)

1. Mở repo trên GitHub, bấm **Code → Codespaces → Create codespace on main**.
2. Đợi 2-5 phút lần đầu (tự cài PHP 8.2 + MariaDB và nạp `database.sql`).
3. Web server tự bật ở cổng **8080** (trong một terminal tên *postAttachCommand*, đừng tắt nó).
   Trình duyệt tự mở trang; nếu không, vào tab **PORTS** → bấm vào cổng `8080`.
   Trang đăng nhập: `/login.php`.

Nếu không thấy cổng 8080 (hoặc lỡ tắt terminal đó), tự bật lại trong terminal:

```bash
php -S 0.0.0.0:8080
```

Muốn mở bằng VS Code trên máy thay vì trình duyệt: cài extension **GitHub Codespaces**,
rồi `Ctrl+Shift+P` → *Codespaces: Connect to Codespace*.

## Cách 2: Chạy bằng VS Code + Docker trên máy

Cần cài **Docker Desktop** và extension **Dev Containers** cho VS Code.
Mở thư mục này trong VS Code → `Ctrl+Shift+P` → *Dev Containers: Reopen in Container*.
Sau đó mở http://localhost:8080/login.php

## Cách 3: Chạy bằng XAMPP

1. Chép thư mục này vào `C:\xampp\htdocs\qlsv`.
2. Start Apache + MySQL, vào phpMyAdmin → tab **Import** → chọn `database.sql`.
3. Tab **SQL**, chạy:
   ```sql
   CREATE USER 'qlsv'@'localhost' IDENTIFIED BY 'qlsv123';
   GRANT ALL PRIVILEGES ON qlsv_db.* TO 'qlsv'@'localhost';
   ```
4. Mở http://localhost/qlsv/login.php

## Gửi email

Không điền mật khẩu Gmail vào `config.php` nếu repo để công khai.
Trên Codespaces: GitHub → **Settings → Codespaces → Secrets**, thêm `SMTP_USER` (địa chỉ Gmail)
và `SMTP_PASS` (App Password 16 ký tự), chọn repo này, rồi khởi động lại codespace.

## Làm lại dữ liệu từ đầu (Codespaces / Docker)

```bash
mysql -h 127.0.0.1 -u qlsv -pqlsv123 < database.sql
```
