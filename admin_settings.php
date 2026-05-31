<?php
/*
 * File: admin_settings.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:31:30 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 * License: The GNU General Public License, Version 3 (GPL-3.0) - Copyright (C) 2026 Erwan Setyo Budi. This program is free software.
 */

if (!defined('INDEX_AUTH')) {
    die("can not access this file directly");
}

use SLiMS\DB;

$db = DB::getInstance();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update settings logic here
    $message = '<div class="alert alert-success">Pengaturan berhasil disimpan</div>';
}

ob_start();
?>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Pengaturan Visitor Advanced</h3>
    </div>
    <div class="box-body">
        <?= $message ?? '' ?>
        <form method="post" class="form-horizontal">
            <div class="form-group">
                <label class="col-sm-3 control-label">Tampilkan Suara</label>
                <div class="col-sm-9">
                    <input type="checkbox" name="enable_voice" value="1"> Ya, aktifkan suara
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">Batas Kunjungan (menit)</label>
                <div class="col-sm-9">
                    <input type="number" name="visit_limit" class="form-control" value="30" style="width: 150px">
                    <small>Minimal waktu antar kunjungan untuk anggota yang sama</small>
                </div>
            </div>
            <div class="form-group">
                <div class="col-sm-offset-3 col-sm-9">
                    <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
$main_content = ob_get_clean();
$page_title = 'Visitor Advanced Settings';
include SIMBIO_BASE_DIR . 'admin/template/default/admin_template.php';
?>