<?php
/*
 * File: 5_InsertDefaultData.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:38:37 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 * License: The GNU General Public License, Version 3 (GPL-3.0) - Copyright (C) 2026 Erwan Setyo Budi. This program is free software.
 */

use SLiMS\Table\Schema;

class InsertDefaultData extends \SLiMS\Migration\Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    function up()
    {
        $db = \SLiMS\DB::getInstance();
        
        // Insert default visitor_answers
        $defaultAnswers = [
            ['answer_list' => 'Kunjungan biasa (membaca, meminjam, mengembalikan buku)', 'sort_order' => 1],
            ['answer_list' => 'Penelitian', 'sort_order' => 2],
            ['answer_list' => 'Study Tour', 'sort_order' => 3],
            ['answer_list' => 'Kunjungan Komputer dan Internet', 'sort_order' => 4],
            ['answer_list' => 'Tugas Kuliah', 'sort_order' => 5],
            ['answer_list' => 'Pencarian Literatur', 'sort_order' => 6],
        ];
        
        $check = $db->query("SELECT COUNT(*) as total FROM visitor_answers");
        $result = $check->fetch(\PDO::FETCH_ASSOC);
        
        if ($result['total'] == 0) {
            $stmt = $db->prepare("INSERT INTO visitor_answers (answer_list, is_active, sort_order, input_date) VALUES (?, 1, ?, NOW())");
            foreach ($defaultAnswers as $answer) {
                $stmt->execute([$answer['answer_list'], $answer['sort_order']]);
            }
        }
        
        // Insert default visitor_education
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
        
        $check = $db->query("SELECT COUNT(*) as total FROM visitor_education");
        $result = $check->fetch(\PDO::FETCH_ASSOC);
        
        if ($result['total'] == 0) {
            $stmt = $db->prepare("INSERT INTO visitor_education (education_list, is_active, sort_order, input_date) VALUES (?, 1, ?, NOW())");
            foreach ($defaultEducation as $education) {
                $stmt->execute([$education['education_list'], $education['sort_order']]);
            }
        }
        
        // Insert default visitor_works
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
        
        $check = $db->query("SELECT COUNT(*) as total FROM visitor_works");
        $result = $check->fetch(\PDO::FETCH_ASSOC);
        
        if ($result['total'] == 0) {
            $stmt = $db->prepare("INSERT INTO visitor_works (works_list, is_active, sort_order, input_date) VALUES (?, 1, ?, NOW())");
            foreach ($defaultWorks as $work) {
                $stmt->execute([$work['works_list'], $work['sort_order']]);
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
        // Tidak menghapus data saat plugin dinonaktifkan
    }
}