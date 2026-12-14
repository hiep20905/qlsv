-- =====================================================
-- CSDL qlsv_db - Hệ thống quản lý sinh viên (6 bảng)
-- Import file này bằng phpMyAdmin (tab Import) hoặc:
--   mysql -u root -p < database.sql
-- =====================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS qlsv_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE qlsv_db;

-- Xóa bảng cũ (bảng con trước, bảng cha sau)
DROP TABLE IF EXISTS email_log;
DROP TABLE IF EXISTS taikhoan;
DROP TABLE IF EXISTS diem;
DROP TABLE IF EXISTS mon_hoc;
DROP TABLE IF EXISTS sinhvien;
DROP TABLE IF EXISTS lop;

-- 1. Lớp
CREATE TABLE lop (
    ma_lop       VARCHAR(10)  PRIMARY KEY,
    ten_lop      VARCHAR(100) NOT NULL,
    nganh        VARCHAR(100) NOT NULL,
    nam_nhap_hoc INT          NOT NULL
) ENGINE=InnoDB;

-- 2. Sinh viên
CREATE TABLE sinhvien (
    ma_sv     VARCHAR(10)  PRIMARY KEY,
    ho_ten    VARCHAR(100) NOT NULL,
    ngay_sinh DATE,
    gioi_tinh ENUM('Nam', 'Nữ', 'Khác') NOT NULL DEFAULT 'Nam',
    email     VARCHAR(100) NOT NULL UNIQUE,
    so_dt     VARCHAR(15),
    dia_chi   VARCHAR(200),
    ma_lop    VARCHAR(10)  NOT NULL,
    FOREIGN KEY (ma_lop) REFERENCES lop(ma_lop)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. Môn học
CREATE TABLE mon_hoc (
    ma_mh      VARCHAR(10)  PRIMARY KEY,
    ten_mh     VARCHAR(100) NOT NULL,
    so_tin_chi INT          NOT NULL CHECK (so_tin_chi BETWEEN 1 AND 10)
) ENGINE=InnoDB;

-- 4. Điểm
-- hoc_ky có dạng "2025-1" = học kỳ 1 năm học 2025-2026
-- diem_tong tự tính: 10% chuyên cần + 30% giữa kỳ + 60% cuối kỳ
CREATE TABLE diem (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    ma_sv            VARCHAR(10)  NOT NULL,
    ma_mh            VARCHAR(10)  NOT NULL,
    hoc_ky           VARCHAR(10)  NOT NULL,
    diem_chuyen_can  DECIMAL(4,2) CHECK (diem_chuyen_can BETWEEN 0 AND 10),
    diem_giua_ky     DECIMAL(4,2) CHECK (diem_giua_ky    BETWEEN 0 AND 10),
    diem_cuoi_ky     DECIMAL(4,2) CHECK (diem_cuoi_ky    BETWEEN 0 AND 10),
    diem_tong        DECIMAL(4,2) AS (ROUND(diem_chuyen_can * 0.1 + diem_giua_ky * 0.3 + diem_cuoi_ky * 0.6, 2)) STORED,
    UNIQUE (ma_sv, ma_mh, hoc_ky),
    FOREIGN KEY (ma_sv) REFERENCES sinhvien(ma_sv) ON DELETE CASCADE  ON UPDATE CASCADE,
    FOREIGN KEY (ma_mh) REFERENCES mon_hoc(ma_mh)  ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. Tài khoản (admin thì ma_sv = NULL)
CREATE TABLE taikhoan (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(50)  NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,              -- lưu chuỗi password_hash()
    role         ENUM('admin', 'sinhvien') NOT NULL DEFAULT 'sinhvien',
    ma_sv        VARCHAR(10)  UNIQUE,
    doi_mat_khau TINYINT(1)   NOT NULL DEFAULT 1,    -- 1 = bắt đổi mật khẩu khi đăng nhập
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ma_sv) REFERENCES sinhvien(ma_sv) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Nhật ký gửi mail (ma_sv = NULL là mail gửi thử)
CREATE TABLE email_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    ma_sv      VARCHAR(10),
    email      VARCHAR(100) NOT NULL,
    tieu_de    VARCHAR(200) NOT NULL,
    hoc_ky     VARCHAR(10),
    trang_thai ENUM('thanh_cong', 'that_bai') NOT NULL,
    loi        VARCHAR(500),
    gui_boi    VARCHAR(50),                          -- username người gửi (không làm khóa ngoại để giữ lịch sử)
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ma_sv, hoc_ky),
    FOREIGN KEY (ma_sv) REFERENCES sinhvien(ma_sv) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- DỮ LIỆU MẪU
-- =====================================================
INSERT INTO lop VALUES
('CNTT01', 'Công nghệ thông tin 01', 'Công nghệ thông tin', 2023),
('CNTT02', 'Công nghệ thông tin 02', 'Công nghệ thông tin', 2023),
('KT01',   'Kế toán 01',             'Kế toán',             2024);

INSERT INTO sinhvien VALUES
('SV001', 'Nguyễn Văn An',    '2005-03-12', 'Nam', 'an.nv@example.com',    '0901000001', 'Hà Nội',      'CNTT01'),
('SV002', 'Trần Thị Bình',    '2005-07-25', 'Nữ',  'binh.tt@example.com',  '0901000002', 'Hải Phòng',   'CNTT01'),
('SV003', 'Lê Hoàng Cường',   '2005-01-08', 'Nam', 'cuong.lh@example.com', '0901000003', 'Nam Định',    'CNTT01'),
('SV004', 'Phạm Thu Dung',    '2005-11-30', 'Nữ',  'dung.pt@example.com',  '0901000004', 'Hà Nội',      'CNTT02'),
('SV005', 'Hoàng Minh Đức',   '2005-05-17', 'Nam', 'duc.hm@example.com',   '0901000005', 'Thái Bình',   'CNTT02'),
('SV006', 'Vũ Ngọc Hà',       '2006-02-14', 'Nữ',  'ha.vn@example.com',    '0901000006', 'Bắc Ninh',    'KT01'),
('SV007', 'Đặng Quốc Huy',    '2006-09-03', 'Nam', 'huy.dq@example.com',   '0901000007', 'Hưng Yên',    'KT01');

INSERT INTO mon_hoc VALUES
('LTW',  'Lập trình Web',            3),
('CSDL', 'Cơ sở dữ liệu',            3),
('CTDL', 'Cấu trúc dữ liệu và GT',   4),
('TA1',  'Tiếng Anh 1',              2),
('NLKT', 'Nguyên lý kế toán',        3);

INSERT INTO diem (ma_sv, ma_mh, hoc_ky, diem_chuyen_can, diem_giua_ky, diem_cuoi_ky) VALUES
('SV001', 'LTW',  '2025-1', 10, 8.5, 9),
('SV001', 'CSDL', '2025-1', 9,  7,   8),
('SV001', 'TA1',  '2025-1', 8,  6,   7),
('SV002', 'LTW',  '2025-1', 9,  6,   5.5),
('SV002', 'CSDL', '2025-1', 8,  4,   3),
('SV003', 'LTW',  '2025-1', 7,  5,   2.5),
('SV003', 'CSDL', '2025-1', 6,  3.5, 3),
('SV004', 'LTW',  '2025-1', 10, 9,   9.5),
('SV004', 'CTDL', '2025-1', 10, 8,   8.5),
('SV005', 'CTDL', '2025-1', 8,  7,   6.5),
('SV006', 'NLKT', '2025-1', 9,  7.5, 8),
('SV006', 'TA1',  '2025-1', 10, 8,   9),
('SV007', 'NLKT', '2025-1', 7,  5,   6),
('SV001', 'CTDL', '2025-2', 9,  8,   8.5),
('SV002', 'CSDL', '2025-2', 9,  6,   6.5);

-- Tài khoản mẫu
--   admin / admin123   (không bắt đổi mật khẩu)
--   SV001..SV007 / 123456 (bắt đổi mật khẩu lần đầu)
INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau) VALUES
('admin', '$2y$10$0UnZy6A4k1F7zWBarHE5i.noYEPOReKWooE.oB9qo.SbFzhO0xJ6e', 'admin', NULL, 0),
('SV001', '$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG', 'sinhvien', 'SV001', 1),
('SV002', '$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG', 'sinhvien', 'SV002', 1),
('SV003', '$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG', 'sinhvien', 'SV003', 1),
('SV004', '$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG', 'sinhvien', 'SV004', 1),
('SV005', '$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG', 'sinhvien', 'SV005', 1),
('SV006', '$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG', 'sinhvien', 'SV006', 1),
('SV007', '$2y$10$XWrHP0C/gBr9w9Rn3co3CeyXzB13aj7gN/C.bSk23NNQ7POqvydfG', 'sinhvien', 'SV007', 1);
