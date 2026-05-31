<?php
/*
 * File: visitor_advanced_page.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:33:14 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 * License: The GNU General Public License, Version 3 (GPL-3.0) - Copyright (C) 2026 Erwan Setyo Budi. This program is free software.
 */

if (!defined('INDEX_AUTH')) {
    die("can not access this file directly");
}

// Load required libraries
use SLiMS\DB;

// Tentukan base URL plugin
$plugin_base_url = SWB . 'plugins/visitor_advanced/';

// Ambil data untuk form
$db = DB::getInstance();

// Get answers
$answers = $db->query("SELECT * FROM visitor_answers WHERE is_active = 1 ORDER BY sort_order");
$answer_list = $answers->fetchAll(PDO::FETCH_ASSOC);

// Get works
$works = $db->query("SELECT * FROM visitor_works WHERE is_active = 1 ORDER BY sort_order");
$work_list = $works->fetchAll(PDO::FETCH_ASSOC);

// Get education
$educations = $db->query("SELECT * FROM visitor_education WHERE is_active = 1 ORDER BY sort_order");
$education_list = $educations->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$today = date('Y-m-d');
$month = date('Y-m');
$year = date('Y');

$stats = [
    'today' => $db->query("SELECT COUNT(*) as total FROM visitor_count WHERE DATE(checkin_date) = '$today'")->fetch(PDO::FETCH_ASSOC)['total'],
    'month' => $db->query("SELECT COUNT(*) as total FROM visitor_count WHERE DATE_FORMAT(checkin_date, '%Y-%m') = '$month'")->fetch(PDO::FETCH_ASSOC)['total'],
    'year' => $db->query("SELECT COUNT(*) as total FROM visitor_count WHERE YEAR(checkin_date) = '$year'")->fetch(PDO::FETCH_ASSOC)['total']
];

// Get library info from sysconf (bawaan template)
$library_name = $sysconf['library_name'] ?? 'Perpustakaan Digital';
$library_subname = $sysconf['library_subname'] ?? '';

$library_city = $sysconf['library_city'] ?? '';
$library_phone = $sysconf['library_phone'] ?? '';
$library_email = $sysconf['library_email'] ?? '';



// ============================================
// Fungsi untuk cek keberadaan file
// ============================================

function isLogoExists($filename) {
    if (empty($filename)) return false;
    $path = SB . 'images/default/' . $filename;
    if (file_exists($path)) return true;
    global $sysconf;
    $template_path = SB . 'template/' . ($sysconf['template']['theme'] ?? 'default') . '/assets/images/';
    if (file_exists($template_path . $filename)) return true;
    return false;
}

function isWebiconExists($filename) {
    if (empty($filename)) return false;
    $path = SB . 'images/default/' . $filename;
    if (file_exists($path)) return true;
    return false;
}

// Ambil logo dari setting template
$logo_image = '';
if (isset($sysconf['logo_image']) && !empty($sysconf['logo_image'])) {
    if (isLogoExists($sysconf['logo_image'])) {
        $logo_image = SWB . 'lib/minigalnano/createthumb.php?filename=images/default/' . $sysconf['logo_image'] . '&width=200';
    }
}

if (empty($logo_image)) {
    $template_theme = $sysconf['template']['theme'] ?? 'default';
    $default_logo = SB . 'template/' . $template_theme . '/assets/images/logo.png';
    if (file_exists($default_logo)) {
        $logo_image = SWB . 'template/' . $template_theme . '/assets/images/logo.png';
    }
}

if (empty($logo_image)) {
    $logo_image = 'https://static.slims.web.id/logo.svg';
}

// Ambil icon/webicon
$webicon = '';
if (isset($sysconf['webicon']) && !empty($sysconf['webicon'])) {
    if (isWebiconExists($sysconf['webicon'])) {
        $webicon = SWB . 'lib/minigalnano/createthumb.php?filename=images/default/' . $sysconf['webicon'] . '&width=130';
    }
}

if (empty($webicon)) {
    $default_icon = SB . 'webicon.ico';
    if (file_exists($default_icon)) {
        $webicon = SWB . 'webicon.ico';
    } else {
        $webicon = SWB . 'favicon.ico';
    }
}

// Ambil quotes otomatis dari API
$quotes = ['content' => 'Membaca adalah jendela dunia, dengan membaca kita bisa menjelajahi seluruh dunia tanpa harus ke mana-mana.', 'author' => 'Erwan Setyo Budi'];
try {
    $ch = curl_init('https://slims.web.id/kutipan/');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        $quote_data = json_decode($response, true);
        if ($quote_data && isset($quote_data['content'])) {
            $quotes = $quote_data;
        }
    }
} catch (Exception $e) {
    // Gunakan quotes default jika gagal
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'];
    
    try {
        switch ($action) {
            case 'check_member':
                $memberId = trim($_POST['member_id']);
                $query = $db->prepare("SELECT member_id, member_name, member_image FROM member WHERE member_id = ?");
                $query->execute([$memberId]);
                
                if ($query->rowCount() > 0) {
                    $member = $query->fetch(PDO::FETCH_ASSOC);
                    $photo = null;
                    if ($member['member_image'] && file_exists(SB . 'images/persons/' . $member['member_image'])) {
                        $photo = SWB . 'images/persons/' . $member['member_image'];
                    }
                    echo json_encode([
                        'status' => 'success',
                        'member_name' => $member['member_name'],
                        'photo' => $photo
                    ]);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Nomor anggota tidak ditemukan']);
                }
                break;
                
            case 'save_member':
                $memberId = trim($_POST['member_id']);
                $answerId = intval($_POST['answer_id']);
                
                $query = $db->prepare("SELECT member_name, inst_name FROM member WHERE member_id = ?");
                $query->execute([$memberId]);
                $member = $query->fetch(PDO::FETCH_ASSOC);
                
                $insert = $db->prepare("
                    INSERT INTO visitor_count 
                    (member_id, member_name, institution, visitor_type, answer_id, checkin_date) 
                    VALUES (?, ?, ?, 'member', ?, NOW())
                ");
                $insert->execute([$memberId, $member['member_name'], $member['inst_name'] ?? '', $answerId]);
                
                // Kirim nama anggota untuk suara
                echo json_encode([
                    'status' => 'success', 
                    'message' => 'Selamat menikmati layanan perpustakaan!',
                    'visitor_name' => $member['member_name']
                ]);
                break;
                
            case 'save_non_member':
                $name = trim($_POST['name']);
                $institution = trim($_POST['institution']);
                $workId = intval($_POST['work_id']);
                $educationId = intval($_POST['education_id']);
                $gender = intval($_POST['gender']);
                $address = trim($_POST['address']);
                $answerId = intval($_POST['answer_id']);
                
                $visitorId = 'VST' . date('YmdHis') . rand(100, 999);
                
                $insert = $db->prepare("
                    INSERT INTO visitor_count 
                    (member_id, member_name, institution, visitor_type, gender, work_id, education_id, address, answer_id, checkin_date) 
                    VALUES (?, ?, ?, 'non_member', ?, ?, ?, ?, ?, NOW())
                ");
                $insert->execute([$visitorId, $name, $institution, $gender, $workId, $educationId, $address, $answerId]);
                
                // Kirim nama untuk suara
                echo json_encode([
                    'status' => 'success', 
                    'message' => 'Selamat datang di perpustakaan kami!', 
                    'visitor_id' => $visitorId,
                    'visitor_name' => $name
                ]);
                break;
                
            case 'save_group':
                $leaderName = trim(substr($_POST['leader_name'], 0, 100));
                $leaderPhone = trim(substr($_POST['leader_phone'], 0, 20));
                $institution = trim(substr($_POST['institution'], 0, 100));
                $institutionAddress = trim(substr($_POST['institution_address'], 0, 255));
                $institutionPhone = trim(substr($_POST['institution_phone'], 0, 20));
                $institutionEmail = trim(substr($_POST['institution_email'], 0, 50));
                $totalPerson = intval($_POST['total_person']);
                $totalMale = intval($_POST['total_male']);
                $totalFemale = intval($_POST['total_female']);
                $workId = intval($_POST['work_id']) ?: null;
                $educationId = intval($_POST['education_id']) ?: null;
                $answerId = intval($_POST['answer_id']);
                
                $timestamp = date('ymdHis');
                $groupId = 'GRP' . $timestamp;
                $checkinDate = date('Y-m-d H:i:s');
                
                $insertCount = 0;
                $maxPerGroup = 50;
                
                $totalMale = min($totalMale, $maxPerGroup);
                $totalFemale = min($totalFemale, $maxPerGroup);
                
                for ($i = 1; $i <= $totalMale && $insertCount < $maxPerGroup; $i++) {
                    $memberId = $groupId . 'M' . $i;
                    $memberName = substr($leaderName . ' (' . $institution . ') L' . $i, 0, 200);
                    
                    $insert = $db->prepare("
                        INSERT INTO visitor_count 
                        (member_id, member_name, institution, visitor_type, gender, work_id, education_id, 
                         leader_name, leader_phone, institution_address, institution_phone, institution_email, 
                         total_person, total_male, total_female, answer_id, checkin_date) 
                        VALUES (?, ?, ?, 'group', 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insert->execute([
                        $memberId, $memberName, $institution, $workId, $educationId,
                        $leaderName, $leaderPhone, $institutionAddress, $institutionPhone, $institutionEmail,
                        $totalPerson, $totalMale, $totalFemale, $answerId, $checkinDate
                    ]);
                    $insertCount++;
                }
                
                for ($i = 1; $i <= $totalFemale && $insertCount < $maxPerGroup; $i++) {
                    $memberId = $groupId . 'F' . $i;
                    $memberName = substr($leaderName . ' (' . $institution . ') P' . $i, 0, 200);
                    
                    $insert = $db->prepare("
                        INSERT INTO visitor_count 
                        (member_id, member_name, institution, visitor_type, gender, work_id, education_id, 
                         leader_name, leader_phone, institution_address, institution_phone, institution_email, 
                         total_person, total_male, total_female, answer_id, checkin_date) 
                        VALUES (?, ?, ?, 'group', 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insert->execute([
                        $memberId, $memberName, $institution, $workId, $educationId,
                        $leaderName, $leaderPhone, $institutionAddress, $institutionPhone, $institutionEmail,
                        $totalPerson, $totalMale, $totalFemale, $answerId, $checkinDate
                    ]);
                    $insertCount++;
                }
                
                $memberId = $groupId . 'L';
                $memberName = substr($leaderName . ' (Ketua ' . $institution . ')', 0, 200);
                
                $insert = $db->prepare("
                    INSERT INTO visitor_count 
                    (member_id, member_name, institution, visitor_type, gender, work_id, education_id, 
                     leader_name, leader_phone, institution_address, institution_phone, institution_email, 
                     total_person, total_male, total_female, answer_id, checkin_date) 
                    VALUES (?, ?, ?, 'group', NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $insert->execute([
                    $memberId, $memberName, $institution, $workId, $educationId,
                    $leaderName, $leaderPhone, $institutionAddress, $institutionPhone, $institutionEmail,
                    $totalPerson, $totalMale, $totalFemale, $answerId, $checkinDate
                ]);
                $insertCount++;
                
                // Kirim nama instansi untuk suara rombongan
                echo json_encode([
                    'status' => 'success', 
                    'message' => "Selamat datang rombongan dari $institution!",
                    'total_personil' => $insertCount,
                    'group_id' => $groupId,
                    'visitor_name' => $institution
                ]);
                break;
                
            default:
                echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?= $sysconf['default_lang'] ?? 'id' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Check In | <?= htmlspecialchars($library_name) ?></title>
    
    <!-- Favicon dari setting template -->
    <link rel="shortcut icon" href="<?= $webicon ?>" type="image/x-icon"/>
    
    <link href="<?= $plugin_base_url ?>assets/css/tailwind.min.css" rel="stylesheet">
    <link href="<?= $plugin_base_url ?>assets/css/all.min.css" rel="stylesheet">
    <link href="<?= $plugin_base_url ?>assets/css/style.css" rel="stylesheet">
    <script src="<?= $plugin_base_url ?>assets/js/jquery.min.js"></script>

</head>
<body>
    <div class="landing-container">
        <div class="two-columns">
            <!-- LEFT COLUMN - Ilustrasi Sidebar -->
            <div class="illustration-side">
                <div class="illustration-header">
                    <div class="logo">
                        <div class="logo-icon">
                            <?php if ($logo_image && strpos($logo_image, 'static.slims.web.id') === false): ?>
                                <img src="<?= $webicon ?>" alt="Logo">
                            <?php else: ?>
                                <i class="fas fa-book-open"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="library-name"><?= htmlspecialchars($library_name) ?></div>
                            <?php if ($library_subname): ?>
                                <div class="library-subname"><?= htmlspecialchars($library_subname) ?></div>
                            <?php endif; ?>
                            
                        </div>
                    </div>
                </div>
                
                <div class="illustration-middle">
                    <div class="illustration-image">
                        <?php if ($logo_image && strpos($logo_image, 'static.slims.web.id') === false): ?>
                            <img src="<?= $logo_image ?>" alt="Library Logo">
                        <?php else: ?>
                            <i class="fas fa-hand-sparkles"></i>
                        <?php endif; ?>
                    </div>
                    <h2>Selamat Datang!</h2>
                    <p>Silakan melakukan check-in untuk menikmati layanan perpustakaan kami. Daftarkan kunjungan Anda sekarang.</p>
                </div>
                
                <div class="illustration-quote">
                    <div class="quote-text">
                        <i class="fas fa-quote-left" style="margin-right: 8px; opacity: 0.5;"></i>
                        <?= htmlspecialchars($quotes['content']) ?>
                    </div>
                    <div class="quote-author">— <?= htmlspecialchars($quotes['author']) ?> —</div>
                </div>
            </div>
            
            <!-- RIGHT COLUMN - Form Registration -->
            <div class="form-side">
                <div class="form-header">
                    <h1><?= __('Visitor Counter') ?></h1>
                    <div class="datetime-box">
                        <div class="current-date" id="current-date"></div>
                        <div class="current-time" id="current-time"></div>
                    </div>
                </div>
                
                <div class="mini-stats">
                    <div class="mini-stat">
                        <div class="stat-icon"><i class="fas fa-users" style="color: #667eea;"></i></div>
                        <div class="stat-number"><?= number_format($stats['today']) ?></div>
                        <div class="stat-label">Hari Ini</div>
                    </div>
                    <div class="mini-stat">
                        <div class="stat-icon"><i class="fas fa-calendar-week" style="color: #f59e0b;"></i></div>
                        <div class="stat-number"><?= number_format($stats['month']) ?></div>
                        <div class="stat-label">Bulan Ini</div>
                    </div>
                    <div class="mini-stat">
                        <div class="stat-icon"><i class="fas fa-chart-line" style="color: #10b981;"></i></div>
                        <div class="stat-number"><?= number_format($stats['year']) ?></div>
                        <div class="stat-label">Tahun Ini</div>
                    </div>
                </div>
                
                <div class="form-tabs">
                    <button class="form-tab active" data-tab="member"><i class="fas fa-id-card"></i> <?= __('Anggota') ?></button>
                    <button class="form-tab" data-tab="nonmember"><i class="fas fa-user"></i> <?= __('Non Anggota') ?></button>
                    <button class="form-tab" data-tab="group"><i class="fas fa-users"></i> <?= __('Rombongan') ?></button>
                </div>
                
                <!-- Tab Member - Form input -->
                <div id="tab-member" class="tab-pane active">
                    <div class="form-group">
                        <label><i class="fas fa-qrcode"></i> Nomor Anggota</label>
                        <input type="text" id="member-id" placeholder="Masukkan nomor anggota" autocomplete="off">
                    </div>
                    <button id="check-member" class="btn-submit">Cek Anggota</button>
                </div>
                
                <!-- Tab Non Member -->
                <div id="tab-nonmember" class="tab-pane">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Lengkap</label>
                        <input type="text" id="non-name" placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Instansi / Asal</label>
                        <input type="text" id="non-institution" placeholder="Masukkan nama instansi atau asal">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Pekerjaan</label>
                        <div class="radio-group">
                            <?php foreach ($work_list as $work): ?>
                                <label><input type="radio" name="work" value="<?= $work['work_id'] ?>"> <?= htmlspecialchars($work['works_list']) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Pendidikan</label>
                        <div class="radio-group">
                            <?php foreach ($education_list as $education): ?>
                                <label><input type="radio" name="education" value="<?= $education['education_id'] ?>"> <?= htmlspecialchars($education['education_list']) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-venus-mars"></i> Jenis Kelamin</label>
                        <div class="radio-group">
                            <label><input type="radio" name="gender" value="1"> Laki-laki</label>
                            <label><input type="radio" name="gender" value="0"> Perempuan</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-home"></i> Alamat</label>
                        <textarea id="non-address" rows="2" placeholder="Masukkan alamat"></textarea>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-flag-checkered"></i> Tujuan Kunjungan</label>
                        <select id="non-answer">
                            <option value="">Pilih tujuan kunjungan</option>
                            <?php foreach ($answer_list as $answer): ?>
                                <option value="<?= $answer['answer_id'] ?>"><?= htmlspecialchars($answer['answer_list']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="terms-group"><label><input type="checkbox" id="non-terms"> Saya menyetujui <a href="#">syarat & ketentuan</a> yang berlaku</label></div>
                    <div class="flex-buttons"><button id="save-non-member" class="btn-submit">Simpan</button><button id="reset-non-member" class="btn-secondary">Ulangi</button></div>
                </div>
                
                <!-- Tab Group -->
                <div id="tab-group" class="tab-pane">
                    <div class="grid-2">
                        <div class="form-group"><label><i class="fas fa-crown"></i> Nama Ketua Rombongan</label><input type="text" id="group-leader"></div>
                        <div class="form-group"><label><i class="fas fa-phone"></i> Telepon Ketua</label><input type="text" id="group-leader-phone"></div>
                        <div class="form-group"><label><i class="fas fa-building"></i> Nama Instansi</label><input type="text" id="group-institution"></div>
                        <div class="form-group"><label><i class="fas fa-map-pin"></i> Alamat Instansi</label><textarea id="group-institution-address" rows="2"></textarea></div>
                        <div class="form-group"><label><i class="fas fa-phone-alt"></i> Telepon Instansi</label><input type="text" id="group-institution-phone"></div>
                        <div class="form-group"><label><i class="fas fa-envelope"></i> Email Instansi</label><input type="email" id="group-institution-email"></div>
                        <div class="form-group"><label><i class="fas fa-users"></i> Jumlah Personil</label><input type="number" id="group-total" min="1" value="1"></div>
                        <div class="form-group"><label><i class="fas fa-mars"></i> Jumlah Laki-laki</label><input type="number" id="group-male" min="0" value="0"></div>
                        <div class="form-group"><label><i class="fas fa-venus"></i> Jumlah Perempuan</label><input type="number" id="group-female" min="0" value="0"></div>
                        <div class="form-group"><label><i class="fas fa-briefcase"></i> Pekerjaan (mayoritas)</label><select id="group-work"><option value="">Pilih pekerjaan</option><?php foreach ($work_list as $work): ?><option value="<?= $work['work_id'] ?>"><?= htmlspecialchars($work['works_list']) ?></option><?php endforeach; ?></select></div>
                        <div class="form-group"><label><i class="fas fa-graduation-cap"></i> Pendidikan (mayoritas)</label><select id="group-education"><option value="">Pilih pendidikan</option><?php foreach ($education_list as $education): ?><option value="<?= $education['education_id'] ?>"><?= htmlspecialchars($education['education_list']) ?></option><?php endforeach; ?></select></div>
                        <div class="form-group full-width"><label><i class="fas fa-flag-checkered"></i> Tujuan Kunjungan</label><select id="group-answer"><option value="">Pilih tujuan kunjungan</option><?php foreach ($answer_list as $answer): ?><option value="<?= $answer['answer_id'] ?>"><?= htmlspecialchars($answer['answer_list']) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="terms-group"><label><input type="checkbox" id="group-terms"> Saya menyetujui <a href="#">syarat & ketentuan</a> yang berlaku</label></div>
                    <div class="flex-buttons"><button id="save-group" class="btn-submit">Simpan</button><button id="reset-group" class="btn-secondary">Ulangi</button></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- MODAL POPUP UNTUK KONFIRMASI DATA ANGGOTA -->
    <div id="memberConfirmModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-check"></i> Konfirmasi Data Anggota</h3>
                <button class="close-modal" id="closeModalBtn">&times;</button>
            </div>
            <div class="modal-body">
                <div class="member-info-container">
                    <img id="modal-photo" src="" alt="Foto Anggota" class="modal-avatar">
                    <div class="modal-member-name" id="modal-name"></div>
                    
                    <div class="modal-form-group">
                        <label><i class="fas fa-question-circle"></i> Tujuan Kunjungan</label>
                        <select id="modal-answer">
                            <option value="">Pilih tujuan kunjungan</option>
                            <?php foreach ($answer_list as $answer): ?>
                                <option value="<?= $answer['answer_id'] ?>"><?= htmlspecialchars($answer['answer_list']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="modal-terms">
                        <label>
                            <input type="checkbox" id="modal-terms" checked> Saya menyetujui <a href="#">syarat & ketentuan</a> yang berlaku
                        </label>
                    </div>
                    
                    <button id="modal-save-member" class="modal-btn">
                        <i class="fas fa-save"></i> Simpan Kunjungan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        // ============================================
        // PENGATURAN DIALEK SUARA
        // ============================================
        // Pilihan dialek:
        // - 'id-ID' (Indonesian)
        // - 'ms-MY' (Malay)
        // - 'en-US' (English US)
        // - 'en-GB' (English UK)
        // - 'ja-JP' (Japanese)
        // - 'zh-CN' (Chinese)
        var voiceConfig = {
            lang: 'ms-MY',           // Bahasa Indonesia
            rate: 0.9,              // Kecepatan bicara (0.5 - 2, default 1)
            pitch: 1,               // Nada suara (0 - 2, default 1)
            volume: 1,              // Volume (0 - 1, default 1)
            preferredVoice: 'Google Bahasa Indonesia'  // Nama suara yang diinginkan (opsional)
        };
        
        // Fungsi untuk mendapatkan suara dengan dialek yang diinginkan
        function getPreferredVoice() {
            return new Promise((resolve) => {
                // Tunggu voices loaded
                if (speechSynthesis.getVoices().length > 0) {
                    resolve(getVoice());
                } else {
                    speechSynthesis.onvoiceschanged = function() {
                        resolve(getVoice());
                    };
                }
            });
        }
        
        function getVoice() {
            var voices = speechSynthesis.getVoices();
            console.log('Voices available:', voices.map(v => v.name + ' (' + v.lang + ')'));
            
            // Cari suara berdasarkan preferensi
            var selectedVoice = null;
            
            // 1. Cari suara dengan nama yang diinginkan
            if (voiceConfig.preferredVoice) {
                selectedVoice = voices.find(v => v.name === voiceConfig.preferredVoice);
            }
            
            // 2. Cari suara dengan bahasa yang diinginkan (prefer female)
            if (!selectedVoice) {
                selectedVoice = voices.find(v => v.lang === voiceConfig.lang && v.name.includes('Google') && v.name.includes('Perempuan'));
            }
            
            // 3. Cari suara dengan bahasa yang diinginkan (female)
            if (!selectedVoice) {
                selectedVoice = voices.find(v => v.lang === voiceConfig.lang && v.name.toLowerCase().includes('female'));
            }
            
            // 4. Cari suara dengan bahasa yang diinginkan (male)
            if (!selectedVoice) {
                selectedVoice = voices.find(v => v.lang === voiceConfig.lang && v.name.toLowerCase().includes('male'));
            }
            
            // 5. Cari suara dengan bahasa yang diinginkan (apa saja)
            if (!selectedVoice) {
                selectedVoice = voices.find(v => v.lang === voiceConfig.lang);
            }
            
            // 6. Fallback ke suara pertama yang tersedia
            if (!selectedVoice && voices.length > 0) {
                selectedVoice = voices[0];
            }
            
            console.log('Selected voice:', selectedVoice);
            return selectedVoice;
        }
        
        // Fungsi speak dengan dialek yang dapat diatur
        async function speakWithVoice(message, customConfig = {}) {
            if (!('speechSynthesis' in window)) {
                console.log('Speech synthesis tidak didukung');
                return;
            }
            
            // Gabungkan konfigurasi
            var config = { ...voiceConfig, ...customConfig };
            
            var utterance = new SpeechSynthesisUtterance(message);
            utterance.lang = config.lang;
            utterance.rate = config.rate;
            utterance.pitch = config.pitch;
            utterance.volume = config.volume;
            
            // Set voice jika tersedia
            var voice = await getPreferredVoice();
            if (voice) {
                utterance.voice = voice;
            }
            
            speechSynthesis.cancel();
            speechSynthesis.speak(utterance);
        }
        
        // Fungsi untuk mengubah pengaturan suara (bisa dipanggil dari mana saja)
        window.setVoiceConfig = function(config) {
            voiceConfig = { ...voiceConfig, ...config };
            console.log('Voice config updated:', voiceConfig);
        };
        
        // Fungsi untuk mendapatkan konfigurasi suara saat ini
        window.getVoiceConfig = function() {
            return voiceConfig;
        };
        
        // ============================================
        // CLOCK FUNCTION
        // ============================================
        function updateDateTime() {
            const now = new Date();
            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const day = days[now.getDay()];
            const date = now.getDate();
            const month = now.getMonth() + 1;
            const year = now.getFullYear();
            const time = now.toLocaleTimeString('id-ID');
            
            $('#current-date').html('<i class="far fa-calendar-alt"></i> ' + day + ', ' + date + '/' + month + '/' + year);
            $('#current-time').text(time);
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
        
        // ============================================
        // TAB SWITCHING
        // ============================================
        $('.form-tab').click(function() {
            $('.form-tab').removeClass('active');
            $(this).addClass('active');
            $('.tab-pane').removeClass('active');
            $('#tab-' + $(this).data('tab')).addClass('active');
        });
        
        // ============================================
        // MEMBER CHECK - TAMPILKAN MODAL
        // ============================================
        var memberModal = $('#memberConfirmModal');
        var currentMemberId = '';
        var currentMemberName = '';
        
        $('#check-member').click(function() {
            const memberId = $('#member-id').val();
            if (!memberId) { showToast('Masukkan nomor anggota', 'error'); return; }
            
            $.ajax({
                url: window.location.href, 
                method: 'POST', 
                data: { action: 'check_member', member_id: memberId }, 
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        currentMemberId = memberId;
                        currentMemberName = response.member_name;
                        $('#modal-photo').attr('src', response.photo || '<?= SWB ?>images/persons/person.png');
                        $('#modal-name').text(response.member_name);
                        $('#modal-answer').val('');
                        memberModal.addClass('show');
                        $('body').css('overflow', 'hidden');
                        showToast('Data anggota ditemukan, silakan konfirmasi', 'success');
                        speakWithVoice('Data anggota ' + response.member_name + ' ditemukan');
                    } else { 
                        showToast(response.message, 'error');
                        speakWithVoice(response.message);
                    }
                }, 
                error: function() { showToast('Terjadi kesalahan', 'error'); }
            });
        });
        
        // ============================================
        // MODAL CONTROLS
        // ============================================
        $('#closeModalBtn, #memberConfirmModal').click(function(e) {
            if (e.target === this) {
                memberModal.removeClass('show');
                $('body').css('overflow', 'auto');
                $('#member-id').val('');
            }
        });
        
        // ============================================
        // SAVE MEMBER FROM MODAL - SUARA DENGAN NAMA
        // ============================================
        $('#modal-save-member').click(function() {
            if (!$('#modal-terms').is(':checked')) { 
                showToast('Anda harus menyetujui syarat & ketentuan', 'error'); 
                return; 
            }
            
            const answerId = $('#modal-answer').val();
            if (!answerId) { 
                showToast('Pilih tujuan kunjungan', 'error'); 
                return; 
            }
            
            $.ajax({
                url: window.location.href, 
                method: 'POST', 
                data: { action: 'save_member', member_id: currentMemberId, answer_id: answerId }, 
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        showToast(response.message, 'success');
                        // SUARA: Terimakasih [NAMA]. Selamat Berliterasi
                        var message = 'Terimakasih ' + currentMemberName + '. Selamat Berliterasi';
                        speakWithVoice(message);
                        memberModal.removeClass('show');
                        $('body').css('overflow', 'auto');
                        $('#member-id').val('');
                        $('#modal-answer').val('');
                        location.reload();
                    } else { 
                        showToast(response.message, 'error'); 
                    }
                }, 
                error: function() { showToast('Terjadi kesalahan', 'error'); }
            });
        });
        
        // ============================================
        // NON MEMBER FUNCTIONS - SUARA DENGAN NAMA
        // ============================================
        $('#save-non-member').click(function() {
            if (!$('#non-terms').is(':checked')) { showToast('Anda harus menyetujui syarat & ketentuan', 'error'); return; }
            
            var visitorName = $('#non-name').val();
            var data = { 
                action: 'save_non_member', 
                name: visitorName,
                institution: $('#non-institution').val(),
                work_id: $('input[name="work"]:checked').val(), 
                education_id: $('input[name="education"]:checked').val(), 
                gender: $('input[name="gender"]:checked').val(), 
                address: $('#non-address').val(), 
                answer_id: $('#non-answer').val() 
            };
            
            if (!data.name || !data.work_id || !data.education_id || data.gender === undefined || !data.answer_id) { 
                showToast('Lengkapi semua data', 'error'); 
                return; 
            }
            
            $.ajax({ url: window.location.href, method: 'POST', data: data, dataType: 'json',
                success: function(response) { 
                    if (response.status === 'success') { 
                        showToast(response.message, 'success');
                        // SUARA: Terimakasih [NAMA]. Selamat Berliterasi
                        var message = 'Terimakasih ' + visitorName + '. Selamat Berliterasi';
                        speakWithVoice(message);
                        resetNonMemberForm(); 
                    } else { 
                        showToast(response.message, 'error'); 
                    } 
                },
                error: function() { showToast('Terjadi kesalahan', 'error'); }
            });
        });
        
        $('#reset-non-member').click(function() { resetNonMemberForm(); });
        
        function resetNonMemberForm() { 
            $('#non-name').val(''); 
            $('#non-institution').val('');
            $('input[name="work"]').prop('checked', false); 
            $('input[name="education"]').prop('checked', false); 
            $('input[name="gender"]').prop('checked', false); 
            $('#non-address').val(''); 
            $('#non-answer').val(''); 
            $('#non-terms').prop('checked', false); 
        }
        
        // ============================================
        // GROUP FUNCTIONS - SUARA DENGAN NAMA INSTANSI
        // ============================================
        $('#save-group').click(function() {
            if (!$('#group-terms').is(':checked')) { showToast('Anda harus menyetujui syarat & ketentuan', 'error'); return; }
            
            var institutionName = $('#group-institution').val();
            var data = { action: 'save_group', leader_name: $('#group-leader').val(), leader_phone: $('#group-leader-phone').val(), institution: institutionName, institution_address: $('#group-institution-address').val(), institution_phone: $('#group-institution-phone').val(), institution_email: $('#group-institution-email').val(), total_person: $('#group-total').val(), total_male: $('#group-male').val(), total_female: $('#group-female').val(), work_id: $('#group-work').val(), education_id: $('#group-education').val(), answer_id: $('#group-answer').val() };
            
            if (!data.leader_name || !data.institution || !data.answer_id) { showToast('Lengkapi data yang diperlukan', 'error'); return; }
            
            $.ajax({ url: window.location.href, method: 'POST', data: data, dataType: 'json',
                success: function(response) { 
                    if (response.status === 'success') { 
                        showToast(response.message, 'success');
                        // SUARA: Terimakasih [NAMA INSTANSI]. Selamat Berliterasi
                        var message = 'Terimakasih ' + institutionName + '. Selamat Berliterasi';
                        speakWithVoice(message);
                        resetGroupForm(); 
                    } else { 
                        showToast(response.message, 'error'); 
                    } 
                },
                error: function() { showToast('Terjadi kesalahan', 'error'); }
            });
        });
        
        $('#reset-group').click(function() { resetGroupForm(); });
        function resetGroupForm() { 
            $('#group-leader').val(''); 
            $('#group-leader-phone').val(''); 
            $('#group-institution').val(''); 
            $('#group-institution-address').val(''); 
            $('#group-institution-phone').val(''); 
            $('#group-institution-email').val(''); 
            $('#group-total').val('1'); 
            $('#group-male').val('0'); 
            $('#group-female').val('0'); 
            $('#group-work').val(''); 
            $('#group-education').val(''); 
            $('#group-answer').val(''); 
            $('#group-terms').prop('checked', false); 
        }
        
        // ============================================
        // TOAST & SPEECH (Legacy)
        // ============================================
        window.showToast = function(message, type) { 
            const toast = $('<div class="toast-' + type + '">' + message + '</div>'); 
            $('body').append(toast); 
            setTimeout(function() { toast.fadeOut(300, function() { $(this).remove(); }); }, 3000); 
        };
        
        // Legacy speak function untuk kompatibilitas dengan kode lama yang mungkin memanggil speak()
        function speak(message) { 
            speakWithVoice(message);
        }
    });
    </script>
</body>
</html>
<?php
exit();
?>