<?php
/*
 * File: 4_AddColumnsToVisitorCount.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:38:19 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 */

use SLiMS\Table\Schema;
use SLiMS\Table\Blueprint;

class AddColumnsToVisitorCount extends \SLiMS\Migration\Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    function up()
    {
        // Cek apakah tabel visitor_count ada
        if (!Schema::table('visitor_count')->isExists()) {
            return;
        }
        
        // Tambah kolom visitor_type jika belum ada
        if (!Schema::table('visitor_count')->column('visitor_type')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `visitor_type` ENUM('member', 'non_member', 'group') DEFAULT 'non_member' AFTER `room_code`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom gender jika belum ada
        if (!Schema::table('visitor_count')->column('gender')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `gender` TINYINT(1) DEFAULT NULL AFTER `visitor_type`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom work_id jika belum ada
        if (!Schema::table('visitor_count')->column('work_id')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `work_id` INT DEFAULT NULL AFTER `gender`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom education_id jika belum ada
        if (!Schema::table('visitor_count')->column('education_id')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `education_id` INT DEFAULT NULL AFTER `work_id`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom answer_id jika belum ada
        if (!Schema::table('visitor_count')->column('answer_id')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `answer_id` INT DEFAULT NULL AFTER `education_id`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom address jika belum ada
        if (!Schema::table('visitor_count')->column('address')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `address` TEXT DEFAULT NULL AFTER `answer_id`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom phone jika belum ada
        if (!Schema::table('visitor_count')->column('phone')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `phone` VARCHAR(50) DEFAULT NULL AFTER `address`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom email jika belum ada
        if (!Schema::table('visitor_count')->column('email')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `email` VARCHAR(100) DEFAULT NULL AFTER `phone`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom total_person jika belum ada
        if (!Schema::table('visitor_count')->column('total_person')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `total_person` INT DEFAULT 1 AFTER `email`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom total_male jika belum ada
        if (!Schema::table('visitor_count')->column('total_male')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `total_male` INT DEFAULT 0 AFTER `total_person`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom total_female jika belum ada
        if (!Schema::table('visitor_count')->column('total_female')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `total_female` INT DEFAULT 0 AFTER `total_male`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom leader_name jika belum ada
        if (!Schema::table('visitor_count')->column('leader_name')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `leader_name` VARCHAR(255) DEFAULT NULL AFTER `total_female`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom leader_phone jika belum ada
        if (!Schema::table('visitor_count')->column('leader_phone')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `leader_phone` VARCHAR(50) DEFAULT NULL AFTER `leader_name`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom institution_address jika belum ada
        if (!Schema::table('visitor_count')->column('institution_address')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `institution_address` TEXT DEFAULT NULL AFTER `leader_phone`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom institution_phone jika belum ada
        if (!Schema::table('visitor_count')->column('institution_phone')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `institution_phone` VARCHAR(50) DEFAULT NULL AFTER `institution_address`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah kolom institution_email jika belum ada
        if (!Schema::table('visitor_count')->column('institution_email')->isExists()) {
            $sql = "ALTER TABLE `visitor_count` ADD COLUMN `institution_email` VARCHAR(100) DEFAULT NULL AFTER `institution_phone`";
            \SLiMS\DB::getInstance()->exec($sql);
        }
        
        // Tambah indeks untuk performa query
        $indexes = [
            'idx_visitor_type' => 'visitor_type',
            'idx_checkin_date' => 'checkin_date',
            'idx_work_id' => 'work_id',
            'idx_education_id' => 'education_id',
            'idx_answer_id' => 'answer_id'
        ];
        
        foreach ($indexes as $index_name => $column) {
            try {
                $sql = "ALTER TABLE `visitor_count` ADD INDEX `$index_name` (`$column`)";
                \SLiMS\DB::getInstance()->exec($sql);
            } catch (Exception $e) {
                // Index mungkin sudah ada, abaikan error
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    function down()
    {
        // Tidak menghapus kolom saat plugin dinonaktifkan
        // Data tetap tersimpan meskipun plugin dinonaktifkan
    }
}