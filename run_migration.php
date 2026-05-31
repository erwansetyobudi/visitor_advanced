<?php
/*
 * File: run_migration.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:32:52 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 * License: The GNU General Public License, Version 3 (GPL-3.0) - Copyright (C) 2026 Erwan Setyo Budi. This program is free software.
 */


use SLiMS\DB;

function runMigration()
{
    $db = DB::getInstance();
    $error = [];
    $success = [];
    
    try {
        // ============================================
        // 1. Create visitor_answers table
        // ============================================
        $check = $db->query("SHOW TABLES LIKE 'visitor_answers'");
        if ($check->rowCount() == 0) {
            $sql = "CREATE TABLE IF NOT EXISTS `visitor_answers` (
                `answer_id` int(11) NOT NULL AUTO_INCREMENT,
                `answer_list` varchar(100) NOT NULL,
                `is_active` int(11) DEFAULT 1,
                `sort_order` int(11) DEFAULT 0,
                `input_date` datetime DEFAULT NULL,
                PRIMARY KEY (`answer_id`),
                KEY `is_active` (`is_active`),
                KEY `sort_order` (`sort_order`)
            ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            $db->exec($sql);
            $success[] = "Tabel visitor_answers berhasil dibuat";
        } else {
            $success[] = "Tabel visitor_answers sudah ada";
        }
        
        // ============================================
        // 2. Create visitor_education table
        // ============================================
        $check = $db->query("SHOW TABLES LIKE 'visitor_education'");
        if ($check->rowCount() == 0) {
            $sql = "CREATE TABLE IF NOT EXISTS `visitor_education` (
                `education_id` int(11) NOT NULL AUTO_INCREMENT,
                `education_list` varchar(50) NOT NULL,
                `is_active` int(11) DEFAULT 1,
                `sort_order` int(11) DEFAULT 0,
                `input_date` datetime DEFAULT NULL,
                PRIMARY KEY (`education_id`),
                KEY `is_active` (`is_active`),
                KEY `sort_order` (`sort_order`)
            ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            $db->exec($sql);
            $success[] = "Tabel visitor_education berhasil dibuat";
        } else {
            $success[] = "Tabel visitor_education sudah ada";
        }
        
        // ============================================
        // 3. Create visitor_works table
        // ============================================
        $check = $db->query("SHOW TABLES LIKE 'visitor_works'");
        if ($check->rowCount() == 0) {
            $sql = "CREATE TABLE IF NOT EXISTS `visitor_works` (
                `work_id` int(11) NOT NULL AUTO_INCREMENT,
                `works_list` varchar(100) NOT NULL,
                `is_active` int(11) DEFAULT 1,
                `sort_order` int(11) DEFAULT 0,
                `input_date` datetime DEFAULT NULL,
                PRIMARY KEY (`work_id`),
                KEY `is_active` (`is_active`),
                KEY `sort_order` (`sort_order`)
            ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            $db->exec($sql);
            $success[] = "Tabel visitor_works berhasil dibuat";
        } else {
            $success[] = "Tabel visitor_works sudah ada";
        }
        
        // ============================================
        // 4. Add columns to visitor_count table
        // ============================================
        $check = $db->query("SHOW TABLES LIKE 'visitor_count'");
        if ($check->rowCount() > 0) {
            
            // Daftar kolom yang akan ditambahkan
            $columns_to_add = [
                'visitor_type' => "ALTER TABLE `visitor_count` ADD COLUMN `visitor_type` ENUM('member', 'non_member', 'group') DEFAULT 'non_member' AFTER `room_code`",
                'gender' => "ALTER TABLE `visitor_count` ADD COLUMN `gender` TINYINT(1) DEFAULT NULL AFTER `visitor_type`",
                'work_id' => "ALTER TABLE `visitor_count` ADD COLUMN `work_id` INT DEFAULT NULL AFTER `gender`",
                'education_id' => "ALTER TABLE `visitor_count` ADD COLUMN `education_id` INT DEFAULT NULL AFTER `work_id`",
                'answer_id' => "ALTER TABLE `visitor_count` ADD COLUMN `answer_id` INT DEFAULT NULL AFTER `education_id`",
                'address' => "ALTER TABLE `visitor_count` ADD COLUMN `address` TEXT DEFAULT NULL AFTER `answer_id`",
                'phone' => "ALTER TABLE `visitor_count` ADD COLUMN `phone` VARCHAR(50) DEFAULT NULL AFTER `address`",
                'email' => "ALTER TABLE `visitor_count` ADD COLUMN `email` VARCHAR(100) DEFAULT NULL AFTER `phone`",
                'total_person' => "ALTER TABLE `visitor_count` ADD COLUMN `total_person` INT DEFAULT 1 AFTER `email`",
                'total_male' => "ALTER TABLE `visitor_count` ADD COLUMN `total_male` INT DEFAULT 0 AFTER `total_person`",
                'total_female' => "ALTER TABLE `visitor_count` ADD COLUMN `total_female` INT DEFAULT 0 AFTER `total_male`",
                'leader_name' => "ALTER TABLE `visitor_count` ADD COLUMN `leader_name` VARCHAR(255) DEFAULT NULL AFTER `total_female`",
                'leader_phone' => "ALTER TABLE `visitor_count` ADD COLUMN `leader_phone` VARCHAR(50) DEFAULT NULL AFTER `leader_name`",
                'institution_address' => "ALTER TABLE `visitor_count` ADD COLUMN `institution_address` TEXT DEFAULT NULL AFTER `leader_phone`",
                'institution_phone' => "ALTER TABLE `visitor_count` ADD COLUMN `institution_phone` VARCHAR(50) DEFAULT NULL AFTER `institution_address`",
                'institution_email' => "ALTER TABLE `visitor_count` ADD COLUMN `institution_email` VARCHAR(100) DEFAULT NULL AFTER `institution_phone`"
            ];
            
            // Cek dan tambah kolom satu per satu
            foreach ($columns_to_add as $column_name => $sql) {
                try {
                    // Cek apakah kolom sudah ada
                    $check_column = $db->query("SHOW COLUMNS FROM `visitor_count` LIKE '$column_name'");
                    if ($check_column->rowCount() == 0) {
                        $db->exec($sql);
                        $success[] = "Kolom $column_name berhasil ditambahkan ke visitor_count";
                    } else {
                        $success[] = "Kolom $column_name sudah ada di visitor_count";
                    }
                } catch (Exception $e) {
                    $error[] = "Gagal menambah kolom $column_name: " . $e->getMessage();
                }
            }
            
            // Tambah indeks
            $indexes_to_add = [
                'idx_visitor_type' => 'visitor_type',
                'idx_checkin_date' => 'checkin_date',
                'idx_work_id' => 'work_id',
                'idx_education_id' => 'education_id',
                'idx_answer_id' => 'answer_id'
            ];
            
            foreach ($indexes_to_add as $index_name => $column) {
                try {
                    $check_index = $db->query("SHOW INDEX FROM `visitor_count` WHERE Key_name = '$index_name'");
                    if ($check_index->rowCount() == 0) {
                        $db->exec("ALTER TABLE `visitor_count` ADD INDEX `$index_name` (`$column`)");
                        $success[] = "Index $index_name berhasil ditambahkan";
                    }
                } catch (Exception $e) {
                    $error[] = "Gagal menambah index $index_name: " . $e->getMessage();
                }
            }
        } else {
            $error[] = "Tabel visitor_count tidak ditemukan! Pastikan SLiMS terinstall dengan benar.";
        }
        
        // ============================================
        // 5. Insert default data
        // ============================================
        
        // Insert default answers
        $check = $db->query("SELECT COUNT(*) as total FROM visitor_answers");
        $result = $check->fetch(\PDO::FETCH_ASSOC);
        
        if ($result['total'] == 0) {
            $defaultAnswers = [
                ['answer_list' => 'Kunjungan biasa (membaca, meminjam, mengembalikan buku)', 'sort_order' => 1],
                ['answer_list' => 'Penelitian', 'sort_order' => 2],
                ['answer_list' => 'Study Tour', 'sort_order' => 3],
                ['answer_list' => 'Kunjungan Komputer dan Internet', 'sort_order' => 4],
                ['answer_list' => 'Tugas Kuliah', 'sort_order' => 5],
                ['answer_list' => 'Pencarian Literatur', 'sort_order' => 6],
            ];
            
            $stmt = $db->prepare("INSERT INTO visitor_answers (answer_list, is_active, sort_order, input_date) VALUES (?, 1, ?, NOW())");
            foreach ($defaultAnswers as $answer) {
                $stmt->execute([$answer['answer_list'], $answer['sort_order']]);
            }
            $success[] = "Data default visitor_answers berhasil ditambahkan (" . count($defaultAnswers) . " record)";
        } else {
            $success[] = "Data visitor_answers sudah ada, skip insert";
        }
        
        // Insert default education
        $check = $db->query("SELECT COUNT(*) as total FROM visitor_education");
        $result = $check->fetch(\PDO::FETCH_ASSOC);
        
        if ($result['total'] == 0) {
            $defaultEducation = [
                ['education_list' => 'SD', 'sort_order' => 1],
                ['education_list' => 'SMP', 'sort_order' => 2],
                ['education_list' => 'SMA', 'sort_order' => 3],
                ['education_list' => 'D1', 'sort_order' => 4],
                ['education_list' => 'D2', 'sort_order' => 5],
                ['education_list' => 'D3', 'sort_order' => 6],
                ['education_list' => 'S1', 'sort_order' => 7],
                ['education_list' => 'S2', 'sort_order' => 8],
                ['education_list' => 'S3', 'sort_order' => 9],
                ['education_list' => 'Lainnya', 'sort_order' => 10],
            ];
            
            $stmt = $db->prepare("INSERT INTO visitor_education (education_list, is_active, sort_order, input_date) VALUES (?, 1, ?, NOW())");
            foreach ($defaultEducation as $education) {
                $stmt->execute([$education['education_list'], $education['sort_order']]);
            }
            $success[] = "Data default visitor_education berhasil ditambahkan (" . count($defaultEducation) . " record)";
        } else {
            $success[] = "Data visitor_education sudah ada, skip insert";
        }
        
        // Insert default works
        $check = $db->query("SELECT COUNT(*) as total FROM visitor_works");
        $result = $check->fetch(\PDO::FETCH_ASSOC);
        
        if ($result['total'] == 0) {
            $defaultWorks = [
                ['works_list' => 'Pegawai Negeri', 'sort_order' => 1],
                ['works_list' => 'Pegawai Swasta', 'sort_order' => 2],
                ['works_list' => 'Wiraswasta', 'sort_order' => 3],
                ['works_list' => 'Mahasiswa', 'sort_order' => 4],
                ['works_list' => 'Peneliti', 'sort_order' => 5],
                ['works_list' => 'Dosen', 'sort_order' => 6],
                ['works_list' => 'Guru', 'sort_order' => 7],
                ['works_list' => 'TNI/Polri', 'sort_order' => 8],
                ['works_list' => 'Pensiunan', 'sort_order' => 9],
                ['works_list' => 'Pelajar', 'sort_order' => 10],
                ['works_list' => 'Lainnya', 'sort_order' => 11],
            ];
            
            $stmt = $db->prepare("INSERT INTO visitor_works (works_list, is_active, sort_order, input_date) VALUES (?, 1, ?, NOW())");
            foreach ($defaultWorks as $work) {
                $stmt->execute([$work['works_list'], $work['sort_order']]);
            }
            $success[] = "Data default visitor_works berhasil ditambahkan (" . count($defaultWorks) . " record)";
        } else {
            $success[] = "Data visitor_works sudah ada, skip insert";
        }
        
        // Buat file marker bahwa migration sudah dijalankan
        file_put_contents(__DIR__ . '/.migration_done', date('Y-m-d H:i:s') . "\n" . json_encode($success, JSON_PRETTY_PRINT));
        
        // Simpan log ke session untuk ditampilkan
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['visitor_advanced_migration_success'] = $success;
        $_SESSION['visitor_advanced_migration_error'] = $error;
        
        return true;
        
    } catch (Exception $e) {
        $error[] = "FATAL ERROR: " . $e->getMessage();
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['visitor_advanced_migration_error'] = $error;
        
        error_log("Visitor Advanced Migration Error: " . $e->getMessage());
        error_log("Trace: " . $e->getTraceAsString());
        
        return false;
    }
}

// Jika file ini dipanggil langsung (via HTTP)
if (basename($_SERVER['PHP_SELF']) == 'run_migration.php') {
    header('Content-Type: text/html; charset=utf-8');
    echo "<h1>Visitor Advanced Migration</h1>";
    
    $result = runMigration();
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if ($result) {
        echo "<div style='background: #d4edda; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3 style='color: #155724;'>✅ Migration Berhasil!</h3>";
        echo "<ul>";
        if (isset($_SESSION['visitor_advanced_migration_success'])) {
            foreach ($_SESSION['visitor_advanced_migration_success'] as $msg) {
                echo "<li style='color: #155724;'>✓ " . htmlspecialchars($msg) . "</li>";
            }
        }
        echo "</ul>";
        echo "</div>";
    }
    
    if (!empty($_SESSION['visitor_advanced_migration_error'])) {
        echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3 style='color: #721c24;'>⚠️ Ada Peringatan/Error:</h3>";
        echo "<ul>";
        foreach ($_SESSION['visitor_advanced_migration_error'] as $msg) {
            echo "<li style='color: #721c24;'>✗ " . htmlspecialchars($msg) . "</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    
    echo "<p><a href='" . dirname($_SERVER['PHP_SELF']) . "/visitor_advanced.plugin.php' target='_blank'>Kembali ke Plugin</a></p>";
}