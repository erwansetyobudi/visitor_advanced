<?php
/**
 * Plugin Name: Visitor Advanced
 * Plugin URI: https://github.com/erwansetyobudi/visitor_advanced
 * Description: Sistem pencatatan pengunjung perpustakaan yang modern dengan dukungan anggota, non anggota, dan rombongan. Akses di urlutama/index.php?p=visitor-advanced
 * Version: 1.0.0
 * Author: Erwan Setyo Budi
 * Author URI: https://github.com/erwansetyobudi
 */

use SLiMS\Plugins;
use SLiMS\DB;

$plugins = Plugins::getInstance();

// ============================================
// 🔧 MIGRATION SYSTEM
// ============================================

$plugins->register('admin_session_after_start', function() {
    // Cek apakah migration sudah pernah dijalankan
    $marker_file = __DIR__ . '/.migration_done';
    
    if (!file_exists($marker_file)) {
        require_once __DIR__ . '/run_migration.php';
        runMigration();
        
        // Tampilkan notifikasi
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!empty($_SESSION['visitor_advanced_migration_success'])) {
            toastr('Plugin Visitor Advanced: Migration berhasil!')->success();
        }
        
        if (!empty($_SESSION['visitor_advanced_migration_error'])) {
            toastr('Plugin Visitor Advanced: Ada ' . count($_SESSION['visitor_advanced_migration_error']) . ' error saat migration. Cek log untuk detail.')->error();
        }
    }
});

// ============================================
// 📍 REGISTER PATHS & MENUS
// ============================================

// Register path untuk halaman visitor advanced di OPAC
$plugins->registerMenu('opac', 'visitor-advanced', __DIR__ . '/visitor_advanced_page.php');

// Register menu di Master File
$plugins->registerMenu('master_file', __('Visitor Answers'), __DIR__ . '/admin_answers.php');
$plugins->registerMenu('master_file', __('Visitor Education'), __DIR__ . '/admin_education.php');
$plugins->registerMenu('master_file', __('Visitor Works'), __DIR__ . '/admin_works.php');

// Register menu di Reporting
$plugins->registerMenu('reporting', __('Visitor Daily Report'), __DIR__ . '/report_daily.php');
$plugins->registerMenu('reporting', __('Visitor Statistics'), __DIR__ . '/report_statistics.php');
$plugins->registerMenu('reporting', __('Visitor Details'), __DIR__ . '/report_details.php');