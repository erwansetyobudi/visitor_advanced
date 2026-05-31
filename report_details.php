<?php
/*
 * File: report_details.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:32:22 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 * License: The GNU General Public License, Version 3 (GPL-3.0) - Copyright (C) 2026 Erwan Setyo Budi. This program is free software.
 */

defined('INDEX_AUTH') OR die('Direct access not allowed!');

// IP based access limitation
require LIB.'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-reporting');

// start the session
require SB.'admin/default/session.inc.php';

global $dbs;

// privilege
$can_read  = utility::havePrivilege('reporting', 'r');
if (!$can_read) {
    die('<div class="errorBox">'.__('You don\'t have enough privileges to access this area!').'</div>');
}

require SIMBIO.'simbio_GUI/table/simbio_table.inc.php';
require SIMBIO.'simbio_GUI/paging/simbio_paging.inc.php';
require SIMBIO.'simbio_GUI/form_maker/simbio_form_element.inc.php';

$plugin_id  = $_GET['id']  ?? '';
$plugin_mod = $_GET['mod'] ?? '';
$selfUrl    = pluginUrl(reset: true);

$buildUrl = function(array $params = []) use ($selfUrl, $plugin_id, $plugin_mod) {
    $base = $selfUrl;
    if (!empty($params)) {
        $base .= '&'.http_build_query($params);
    }
    return $base;
};

$reportView = isset($_GET['reportView']);

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
    $visitor_type = isset($_GET['visitor_type']) ? $_GET['visitor_type'] : '';
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="visitor_details_' . $start_date . '_to_' . $end_date . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // Header
    fputcsv($output, ['No', 'Date', 'Time', 'Member ID', 'Visitor Name', 'Type', 'Institution', 'Purpose', 'Gender', 'Education', 'Work', 'Address']);
    
    // Build query
    $where = "DATE(vc.checkin_date) BETWEEN '$start_date' AND '$end_date'";
    if ($visitor_type) {
        $where .= " AND vc.visitor_type = '$visitor_type'";
    }
    if ($search) {
        $search = $dbs->escape_string($search);
        $where .= " AND (vc.member_name LIKE '%$search%' OR vc.member_id LIKE '%$search%' OR vc.institution LIKE '%$search%')";
    }
    
    $sql = "SELECT vc.*, va.answer_list, ve.education_list, vw.works_list 
            FROM visitor_count vc 
            LEFT JOIN visitor_answers va ON vc.answer_id = va.answer_id
            LEFT JOIN visitor_education ve ON vc.education_id = ve.education_id
            LEFT JOIN visitor_works vw ON vc.work_id = vw.work_id
            WHERE $where 
            ORDER BY vc.checkin_date DESC";
    $result = $dbs->query($sql);
    
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        $gender = '';
        if ($row['gender'] === '1') $gender = 'Laki-laki';
        elseif ($row['gender'] === '0') $gender = 'Perempuan';
        
        $type_label = '';
        if ($row['visitor_type'] == 'member') $type_label = 'Anggota';
        elseif ($row['visitor_type'] == 'group') $type_label = 'Rombongan';
        else $type_label = 'Non Anggota';
        
        fputcsv($output, [
            $no++,
            date('Y-m-d', strtotime($row['checkin_date'])),
            date('H:i:s', strtotime($row['checkin_date'])),
            $row['member_id'],
            $row['member_name'],
            $type_label,
            $row['institution'] ?: '-',
            $row['answer_list'] ?: '-',
            $gender,
            $row['education_list'] ?: '-',
            $row['works_list'] ?: '-',
            $row['address'] ?: '-'
        ]);
    }
    
    fclose($output);
    exit;
}

// Jika bukan reportView, tampilkan form filter dengan iframe
if (!$reportView) {
    $current_start = date('Y-m-01');
    $current_end = date('Y-m-d');
?>
<div class="per_title">
    <h2><?php echo __('Visitor Details Report'); ?></h2>
</div>

<div class="infoBox">
    <?php echo __('Filter visitor records by date range and type'); ?>
</div>

<div class="sub_section">
    <form method="get" action="<?php echo $buildUrl(['reportView' => 'true']); ?>" target="reportView" class="form-inline">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($plugin_id); ?>" />
        <input type="hidden" name="mod" value="<?php echo htmlspecialchars($plugin_mod); ?>" />
        <input type="hidden" name="reportView" value="true" />
        
        <div class="form-group mr-2">
            <label class="mr-2"><?php echo __('Start Date'); ?></label>
            <input type="date" name="start_date" class="form-control" value="<?php echo $current_start; ?>">
        </div>
        
        <div class="form-group mr-2">
            <label class="mr-2"><?php echo __('End Date'); ?></label>
            <input type="date" name="end_date" class="form-control" value="<?php echo $current_end; ?>">
        </div>
        
        <div class="form-group mr-2">
            <label class="mr-2"><?php echo __('Visitor Type'); ?></label>
            <select name="visitor_type" class="form-control">
                <option value=""><?php echo __('All'); ?></option>
                <option value="member"><?php echo __('Member'); ?></option>
                <option value="non_member"><?php echo __('Non Member'); ?></option>
                <option value="group"><?php echo __('Group'); ?></option>
            </select>
        </div>
        
        <div class="form-group mr-2">
            <label class="mr-2"><?php echo __('Search'); ?></label>
            <input type="text" name="search" class="form-control" placeholder="Name, ID, Institution" value="">
        </div>
        
        <input type="submit" name="applyFilter" class="btn btn-primary" value="<?php echo __('Filter'); ?>" />
    </form>
</div>

<!-- Export Button outside iframe -->
<div class="m-3" style="margin-bottom: 10px;">
    <a href="<?php echo $buildUrl(['export' => 'csv', 'start_date' => $current_start, 'end_date' => $current_end]); ?>" class="btn btn-success btn-sm" target="_blank">
        <i class="fa fa-download"></i> <?php echo __('Export to CSV'); ?>
    </a>
</div>

<iframe name="reportView" id="reportView" 
        src="<?php echo $buildUrl(['reportView' => 'true', 'start_date' => $current_start, 'end_date' => $current_end]); ?>"
        frameborder="0" style="width:100%; min-height:600px;"></iframe>
<?php
    exit;
}

// Report View Mode (di dalam iframe)
ob_start();

// Get filter values
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$visitor_type = isset($_GET['visitor_type']) ? $_GET['visitor_type'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where = "DATE(vc.checkin_date) BETWEEN '$start_date' AND '$end_date'";
if ($visitor_type) {
    $where .= " AND vc.visitor_type = '$visitor_type'";
}
if ($search) {
    $search_escaped = $dbs->escape_string($search);
    $where .= " AND (vc.member_name LIKE '%$search_escaped%' OR vc.member_id LIKE '%$search_escaped%' OR vc.institution LIKE '%$search_escaped%')";
}

// Count total
$count_sql = "SELECT COUNT(*) as total FROM visitor_count vc WHERE $where";
$total_result = $dbs->query($count_sql);
$total = $total_result ? $total_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total / $limit);

// Get data
$sql = "SELECT vc.*, va.answer_list, ve.education_list, vw.works_list 
        FROM visitor_count vc 
        LEFT JOIN visitor_answers va ON vc.answer_id = va.answer_id
        LEFT JOIN visitor_education ve ON vc.education_id = ve.education_id
        LEFT JOIN visitor_works vw ON vc.work_id = vw.work_id
        WHERE $where 
        ORDER BY vc.checkin_date DESC 
        LIMIT $offset, $limit";
$result = $dbs->query($sql);

// Get counts for stats
$stats_sql = "SELECT 
                SUM(CASE WHEN visitor_type = 'member' THEN 1 ELSE 0 END) as members,
                SUM(CASE WHEN visitor_type = 'non_member' THEN 1 ELSE 0 END) as non_members,
                SUM(CASE WHEN visitor_type = 'group' THEN 1 ELSE 0 END) as `groups`
              FROM visitor_count vc 
              WHERE $where";
$stats_result = $dbs->query($stats_sql);
$stats = $stats_result ? $stats_result->fetch_assoc() : ['members' => 0, 'non_members' => 0, 'groups' => 0];
?>

<!-- Report Title -->
<div class="mb-3">
    <strong><?php echo __('Visitor Details'); ?></strong>
    <span class="text-muted"> (<?php echo $start_date; ?> - <?php echo $end_date; ?>)</span>
</div>

<!-- Stats Summary -->
<div class="row mb-3" style="margin: 0 -5px 15px -5px;">
    <div class="col-md-4" style="padding: 0 5px;">
        <div class="infoBox text-center" style="background:#e8f5e9; margin-bottom:0;">
            <h3><?php echo $stats['members']; ?></h3>
            <p><?php echo __('Members'); ?></p>
        </div>
    </div>
    <div class="col-md-4" style="padding: 0 5px;">
        <div class="infoBox text-center" style="background:#fff3e0; margin-bottom:0;">
            <h3><?php echo $stats['non_members']; ?></h3>
            <p><?php echo __('Non Members'); ?></p>
        </div>
    </div>
    <div class="col-md-4" style="padding: 0 5px;">
        <div class="infoBox text-center" style="background:#e3f2fd; margin-bottom:0;">
            <h3><?php echo $stats['groups']; ?></h3>
            <p><?php echo __('Groups'); ?></p>
        </div>
    </div>
</div>

<!-- Action Buttons inside iframe -->
<div class="btn-group mb-3">
    <a href="#" class="btn btn-default btn-sm printReport" onclick="window.print()">
        <i class="fa fa-print"></i> <?php echo __('Print'); ?>
    </a>
</div>

<!-- Data Table -->
<div class="table-responsive">
    <table class="s-table table table-bordered table-striped" style="width:100%;">
        <thead>
            <tr class="table-warning">
                <th><?php echo __('No'); ?></th>
                <th><?php echo __('Date'); ?></th>
                <th><?php echo __('Time'); ?></th>
                <th><?php echo __('Member ID'); ?></th>
                <th><?php echo __('Visitor Name'); ?></th>
                <th><?php echo __('Type'); ?></th>
                <th><?php echo __('Institution'); ?></th>
                <th><?php echo __('Purpose'); ?></th>
                <th><?php echo __('Gender'); ?></th>
                <th><?php echo __('Education'); ?></th>
                <th><?php echo __('Work'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
            <?php 
            $no = $offset + 1;
            while ($row = $result->fetch_assoc()): 
                $gender = '';
                if ($row['gender'] === '1') $gender = 'Laki-laki';
                elseif ($row['gender'] === '0') $gender = 'Perempuan';
                
                $type_badge = '';
                if ($row['visitor_type'] == 'member') {
                    $type_badge = '<span class="label label-success">Anggota</span>';
                } elseif ($row['visitor_type'] == 'group') {
                    $type_badge = '<span class="label label-info">Rombongan</span>';
                } else {
                    $type_badge = '<span class="label label-warning">Non Anggota</span>';
                }
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo date('Y-m-d', strtotime($row['checkin_date'])); ?></td>
                <td><?php echo date('H:i:s', strtotime($row['checkin_date'])); ?></td>
                <td><?php echo htmlspecialchars($row['member_id']); ?></td>
                <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                <td><?php echo $type_badge; ?></td>
                <td><?php echo htmlspecialchars($row['institution'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($row['answer_list'] ?: '-'); ?></td>
                <td><?php echo $gender; ?></td>
                <td><?php echo htmlspecialchars($row['education_list'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($row['works_list'] ?: '-'); ?></td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="11" class="text-center"><?php echo __('No data found'); ?></td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="pagination-wrapper" style="text-align:center; margin-top:20px;">
    <ul class="pagination" style="display:inline-block; padding-left:0; margin:20px 0; border-radius:4px;">
        <?php if ($page > 1): ?>
        <li style="display:inline;"><a href="<?php echo $buildUrl(['reportView' => 'true', 'page' => $page-1, 'start_date' => $start_date, 'end_date' => $end_date, 'visitor_type' => $visitor_type, 'search' => $search]); ?>" style="position:relative; float:left; padding:6px 12px; margin-left:-1px; line-height:1.42857143; color:#337ab7; text-decoration:none; background-color:#fff; border:1px solid #ddd;">&laquo; Prev</a></li>
        <?php endif; ?>
        
        <?php for ($i = max(1, $page-3); $i <= min($total_pages, $page+3); $i++): ?>
        <li class="<?php echo $i == $page ? 'active' : ''; ?>" style="display:inline;">
            <a href="<?php echo $buildUrl(['reportView' => 'true', 'page' => $i, 'start_date' => $start_date, 'end_date' => $end_date, 'visitor_type' => $visitor_type, 'search' => $search]); ?>" style="position:relative; float:left; padding:6px 12px; margin-left:-1px; line-height:1.42857143; color:#337ab7; text-decoration:none; background-color:#fff; border:1px solid #ddd; <?php echo $i == $page ? 'z-index:2; color:#fff; background-color:#337ab7; border-color:#337ab7;' : ''; ?>"><?php echo $i; ?></a>
        </li>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
        <li style="display:inline;"><a href="<?php echo $buildUrl(['reportView' => 'true', 'page' => $page+1, 'start_date' => $start_date, 'end_date' => $end_date, 'visitor_type' => $visitor_type, 'search' => $search]); ?>" style="position:relative; float:left; padding:6px 12px; margin-left:-1px; line-height:1.42857143; color:#337ab7; text-decoration:none; background-color:#fff; border:1px solid #ddd;">Next &raquo;</a></li>
        <?php endif; ?>
    </ul>
</div>
<?php endif; ?>

<style>
@media print {
    .btn-group, .pagination-wrapper {
        display: none !important;
    }
}
.label {
    display: inline;
    padding: .2em .6em .3em;
    font-size: 75%;
    font-weight: 700;
    line-height: 1;
    color: #fff;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: .25em;
}
.label-success {
    background-color: #5cb85c;
}
.label-info {
    background-color: #5bc0de;
}
.label-warning {
    background-color: #f0ad4e;
}
.text-muted {
    color: #777;
}
.mb-3 {
    margin-bottom: 15px;
}
</style>

<?php
$content = ob_get_clean();
require SB.'/admin/'.$sysconf['admin_template']['dir'].'/pop_iframe_tpl.php';
?>