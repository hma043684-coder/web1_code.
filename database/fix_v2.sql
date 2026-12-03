-- NHAN VIET V2 - Sua loi #1060 khi nang cap phan quyen.
-- Danh cho database nhanviet cua Web1 V1/V2. Sao luu database truoc khi nhap.
-- Khong DROP, DELETE, UPDATE hay INSERT du lieu. Co the nhap lai.
-- DDL MySQL/MariaDB tu dong commit; neu co rang buoc vi pham, dung va kiem tra.
USE `nhanviet`;
SET NAMES utf8mb4;

-- 1. Bo sung vai tro employee neu dang dung kieu ENUM cua V1.
SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'role'
      AND COLUMN_TYPE = 'enum(''admin'',''hr'',''employee'')'
      AND IS_NULLABLE = 'NO'
      AND REPLACE(COLUMN_DEFAULT, CHAR(39), '') = 'employee'
), 'SELECT ''1. role: OK'' AS ket_qua',
   'ALTER TABLE `users` MODIFY COLUMN `role` ENUM(''admin'',''hr'',''employee'') NOT NULL DEFAULT ''employee''');
PREPARE nv_stmt FROM @sql;
EXECUTE nv_stmt;
DEALLOCATE PREPARE nv_stmt;

-- 2. Chi them employee_id neu chua co (sua loi #1060).
SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'employee_id'
), 'SELECT ''2. employee_id: OK'' AS ket_qua',
   'ALTER TABLE `users` ADD COLUMN `employee_id` INT UNSIGNED NULL');
PREPARE nv_stmt FROM @sql;
EXECUTE nv_stmt;
DEALLOCATE PREPARE nv_stmt;

-- 3. Mot ho so nhan vien chi gan voi toi da mot tai khoan.
-- Chap nhan ca unique index tuong duong co ten khac.
SET @sql = IF(EXISTS (
    SELECT INDEX_NAME FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND NON_UNIQUE = 0
    GROUP BY INDEX_NAME
    HAVING COUNT(*) = 1 AND MAX(COLUMN_NAME) = 'employee_id'
), 'SELECT ''3. UNIQUE employee_id: OK'' AS ket_qua',
   'ALTER TABLE `users` ADD UNIQUE KEY `uq_users_employee` (`employee_id`)');
PREPARE nv_stmt FROM @sql;
EXECUTE nv_stmt;
DEALLOCATE PREPARE nv_stmt;

-- 4. Khoa ngoai toi ho so nhan vien, khong xoa ho so dang gan tai khoan.
SET @sql = IF(EXISTS (
    SELECT k.CONSTRAINT_NAME
    FROM information_schema.KEY_COLUMN_USAGE k
    JOIN information_schema.REFERENTIAL_CONSTRAINTS r
      ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
     AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME
    WHERE k.TABLE_SCHEMA = DATABASE() AND k.TABLE_NAME = 'users'
      AND r.DELETE_RULE IN ('RESTRICT','NO ACTION')
    GROUP BY k.CONSTRAINT_NAME
    HAVING COUNT(*) = 1 AND MAX(k.COLUMN_NAME) = 'employee_id'
      AND MAX(k.REFERENCED_TABLE_SCHEMA) = DATABASE()
      AND MAX(k.REFERENCED_TABLE_NAME) = 'employees'
      AND MAX(k.REFERENCED_COLUMN_NAME) = 'id'
), 'SELECT ''4. FOREIGN KEY: OK'' AS ket_qua',
   'ALTER TABLE `users` ADD CONSTRAINT `fk_users_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT');
PREPARE nv_stmt FROM @sql;
EXECUTE nv_stmt;
DEALLOCATE PREPARE nv_stmt;

-- 5. Kiem tra lien ket tai khoan truoc khi them CHECK.
-- Ket qua phai rong. Neu co dong, can sua lien ket dung ho so qua Admin;
-- khong tu dong gan nhan vien, khong doi quyen hay mat khau tai khoan cu.
SELECT u.id, u.username, u.role, u.employee_id AS lien_ket_can_kiem_tra
FROM `users` u LEFT JOIN `employees` e ON e.id = u.employee_id
WHERE (u.role = 'employee' AND e.id IS NULL)
   OR (u.role IN ('admin','hr') AND u.employee_id IS NOT NULL)
   OR u.role NOT IN ('admin','hr','employee');

-- Dung SQL dong de tranh loi bo phan tich CHECK cua phpMyAdmin.
SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
      AND CONSTRAINT_NAME = 'ck_users_employee' AND CONSTRAINT_TYPE = 'CHECK'
), 'SELECT ''5. CHECK role/employee_id: OK'' AS ket_qua',
   'ALTER TABLE `users` ADD CONSTRAINT `ck_users_employee` CHECK ((`role` = ''employee'' AND `employee_id` IS NOT NULL) OR (`role` IN (''admin'',''hr'') AND `employee_id` IS NULL))');
PREPARE nv_stmt FROM @sql;
EXECUTE nv_stmt;
DEALLOCATE PREPARE nv_stmt;

-- 6. Hien thi cau truc va tai khoan (khong hien thi mat khau/hash).
SHOW CREATE TABLE `users`;
SELECT u.username, u.role, u.employee_id, e.code AS ma_nhan_vien, u.active
FROM `users` u LEFT JOIN `employees` e ON e.id = u.employee_id
ORDER BY u.id;
SELECT 'NHAN VIET V2: da chay het file nang cap. Kiem tra ket qua va dang nhap lai.' AS ket_qua;
