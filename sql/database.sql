CREATE DATABASE IF NOT EXISTS civictech_kampus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE civictech_kampus;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS report_updates;
DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS admin;
DROP TABLE IF EXISTS subcategories;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS faculties;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE faculties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subcategories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    UNIQUE KEY uniq_category_name (category_id, name),
    CONSTRAINT fk_subcategories_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE students (
    nim CHAR(13) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_nim CHAR(13) NOT NULL,
    faculty_id INT NOT NULL,
    category_id INT NOT NULL,
    subcategory_id INT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    photo VARCHAR(255) NOT NULL,
    status ENUM('pending','processing','resolved') NOT NULL DEFAULT 'pending',
    upvote INT NOT NULL DEFAULT 0,
    downvote INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_student FOREIGN KEY (student_nim) REFERENCES students(nim) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reports_faculty FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reports_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reports_subcategory FOREIGN KEY (subcategory_id) REFERENCES subcategories(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    student_nim CHAR(13) NOT NULL,
    vote_type ENUM('up','down') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_report_student (report_id, student_nim),
    CONSTRAINT fk_votes_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_votes_student FOREIGN KEY (student_nim) REFERENCES students(nim) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    admin_id INT NOT NULL,
    note TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_report_updates_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_report_updates_admin FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO faculties (name) VALUES
('Fakultas Keguruan dan Ilmu Pendidikan'),
('Fakultas Teknik'),
('Fakultas Ilmu Komputer'),
('Fakultas Ekonomi dan Bisnis'),
('Fakultas Hukum'),
('Fakultas Ilmu Sosial dan Ilmu Politik'),
('Fakultas Pertanian'),
('Fakultas Ilmu Kesehatan'),
('Pascasarjana');

INSERT INTO categories (name) VALUES ('Fisik'), ('Digital');

INSERT INTO subcategories (category_id, name) VALUES
(1, 'AC/Ruangan'),
(1, 'Proyektor/LCD'),
(1, 'Kursi/Meja'),
(1, 'Toilet/Sanitasi'),
(2, 'Wi-Fi/Jaringan'),
(2, 'SIAKAD'),
(2, 'LMS/e-learning'),
(2, 'Laboratorium Komputer');

INSERT INTO admin (username, password) VALUES
('admin', '$2y$10$/e3RF0au3YJkxaX8pYBcneL/F/X2OPRx1WC9V/zlrdt9f2ue4OE1i');
