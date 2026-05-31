<?php
/*
 * File: 1_CreateVisitorAnswersTable.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:37:28 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 * License: The GNU General Public License, Version 3 (GPL-3.0) - Copyright (C) 2026 Erwan Setyo Budi. This program is free software.
 */


use SLiMS\Table\Schema;
use SLiMS\Table\Blueprint;

class CreateVisitorAnswersTable extends \SLiMS\Migration\Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    function up()
    {
        Schema::create('visitor_answers', function(Blueprint $table){
            $table->engine = 'MyISAM';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->autoIncrement('answer_id');
            $table->string('answer_list', 100)->notNull();
            $table->integer('is_active')->nullable()->default(1);
            $table->integer('sort_order')->nullable()->default(0);
            $table->datetime('input_date')->nullable();
            
            // Index
            $table->index('is_active');
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    function down()
    {
        // Tidak menghapus tabel saat plugin dinonaktifkan
        // Schema::drop('visitor_answers');
    }
}