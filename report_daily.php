<?php
/*
 * File: report_daily.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:32:06 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 * License: The GNU General Public License, Version 3 (GPL-3.0) - Copyright (C) 2026 Erwan Setyo Budi. This program is free software.
 */

use SLiMS\Plugins;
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
$can_write = utility::havePrivilege('reporting', 'w');
if (!$can_read) {
    die('<div class="errorBox">'.__('You don\'t have enough privileges to access this area!').'</div>');
}

// include components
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

$page_title = __('Visitor Daily Report');
$reportView = isset($_GET['reportView']);

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="visitor_daily_' . $date . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // Header
    fputcsv($output, ['No', 'Member ID', 'Visitor Name', 'Type', 'Institution', 'Purpose', 'Check-in Time']);
    
    // Get data
    $sql = "SELECT member_id, member_name, visitor_type, institution, answer_id, checkin_date 
            FROM visitor_count 
            WHERE DATE(checkin_date) = '$date' 
            ORDER BY checkin_date DESC";
    $result = $dbs->query($sql);
    
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        // Get answer name
        $answer_name = '';
        if ($row['answer_id']) {
            $ans = $dbs->query("SELECT answer_list FROM visitor_answers WHERE answer_id = " . $row['answer_id']);
            if ($ans && $ans->num_rows) {
                $answer_name = $ans->fetch_row()[0];
            }
        }
        
        $type_label = '';
        if ($row['visitor_type'] == 'member') $type_label = 'Anggota';
        elseif ($row['visitor_type'] == 'group') $type_label = 'Rombongan';
        else $type_label = 'Non Anggota';
        
        fputcsv($output, [
            $no++,
            $row['member_id'],
            $row['member_name'],
            $type_label,
            $row['institution'],
            $answer_name,
            date('H:i:s', strtotime($row['checkin_date']))
        ]);
    }
    
    fclose($output);
    exit;
}

if (!$reportView) {
    $current_date = date('Y-m-d');
?>
<div class="per_title">
    <h2><?php echo __('Visitor Daily Report'); ?></h2>
</div>

<div class="infoBox">
    <?php echo __('Select date to view daily visitor report'); ?>
</div>

<div class="sub_section">
    <form method="get" action="<?php echo $buildUrl(['reportView' => 'true']); ?>" target="reportView" class="form-inline">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($plugin_id); ?>" />
        <input type="hidden" name="mod" value="<?php echo htmlspecialchars($plugin_mod); ?>" />
        <input type="hidden" name="reportView" value="true" />
        
        <div class="form-group mr-2">
            <label class="mr-2"><?php echo __('Date'); ?></label>
            <input type="date" name="date" class="form-control" value="<?php echo $current_date; ?>">
        </div>
        
        <input type="submit" name="applyFilter" class="btn btn-primary" value="<?php echo __('Show Report'); ?>" />
    </form>
</div>

<iframe name="reportView" id="reportView" 
        src="<?php echo $buildUrl(['reportView' => 'true', 'date' => $current_date]); ?>"
        frameborder="0" style="width:100%; min-height:600px;"></iframe>
<?php
    exit;
}

// Report View Mode
ob_start();

$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// PERBAIKAN: Menggunakan backtick untuk reserved keyword 'groups'
$total_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN visitor_type = 'member' THEN 1 ELSE 0 END) as members,
                SUM(CASE WHEN visitor_type = 'non_member' THEN 1 ELSE 0 END) as non_members,
                SUM(CASE WHEN visitor_type = 'group' THEN 1 ELSE 0 END) as `groups`
              FROM visitor_count 
              WHERE DATE(checkin_date) = '$selected_date'";
$stats = $dbs->query($total_sql)->fetch_assoc();

// Get data
$sql = "SELECT vc.*, va.answer_list 
        FROM visitor_count vc 
        LEFT JOIN visitor_answers va ON vc.answer_id = va.answer_id
        WHERE DATE(vc.checkin_date) = '$selected_date' 
        ORDER BY vc.checkin_date DESC";
$result = $dbs->query($sql);
?>

<div class="mb-3">
    <div class="row">
        <div class="col-md-3">
            <div class="infoBox text-center">
                <h3><?php echo $stats['total']; ?></h3>
                <p><?php echo __('Total Visitors'); ?></p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="infoBox text-center" style="background:#e8f5e9;">
                <h3><?php echo $stats['members']; ?></h3>
                <p><?php echo __('Members'); ?></p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="infoBox text-center" style="background:#fff3e0;">
                <h3><?php echo $stats['non_members']; ?></h3>
                <p><?php echo __('Non Members'); ?></p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="infoBox text-center" style="background:#e3f2fd;">
                <h3><?php echo $stats['groups']; ?></h3>
                <p><?php echo __('Groups'); ?></p>
            </div>
        </div>
    </div>
</div>

<div class="btn-group mb-3">
    <a href="<?php echo $buildUrl(['export' => 'csv', 'date' => $selected_date]); ?>" class="btn btn-success btn-sm">
        <i class="fa fa-download"></i> <?php echo __('Export to CSV'); ?>
    </a>
    <a href="#" class="btn btn-default btn-sm printReport" onclick="window.print()">
        <i class="fa fa-print"></i> <?php echo __('Print'); ?>
    </a>
</div>

<div class="table-responsive">
    <table class="s-table table table-bordered table-striped">
        <thead>
            <tr class="table-warning">
                <th><?php echo __('No'); ?></th>
                <th><?php echo __('Time'); ?></th>
                <th><?php echo __('Member ID'); ?></th>
                <th><?php echo __('Visitor Name'); ?></th>
                <th><?php echo __('Type'); ?></th>
                <th><?php echo __('Institution/Group'); ?></th>
                <th><?php echo __('Purpose'); ?></th>
                <th><?php echo __('Detail'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            while ($row = $result->fetch_assoc()):
                $type_label = '';
                if ($row['visitor_type'] == 'member') {
                    $type_label = '<span class="label label-success">Anggota</span>';
                } elseif ($row['visitor_type'] == 'group') {
                    $type_label = '<span class="label label-info">Rombongan</span>';
                } else {
                    $type_label = '<span class="label label-warning">Non Anggota</span>';
                }
                
                $detail = '';
                if ($row['visitor_type'] == 'group') {
                    $detail = sprintf('Leader: %s<br>Personil: %d (L:%d, P:%d)', 
                        $row['leader_name'], 
                        $row['total_person'], 
                        $row['total_male'], 
                        $row['total_female']);
                } elseif ($row['visitor_type'] == 'non_member') {
                    $detail = sprintf('Address: %s', substr($row['address'], 0, 50));
                }
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo date('H:i:s', strtotime($row['checkin_date'])); ?></td>
                <td><?php echo htmlspecialchars($row['member_id']); ?></td>
                <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                <td><?php echo $type_label; ?></td>
                <td><?php echo htmlspecialchars($row['institution'] ?: '-'); ?></td>
                <td><?php echo htmlspecialchars($row['answer_list'] ?: '-'); ?></td>
                <td><small><?php echo $detail; ?></small></td>
            </tr>
            <?php endwhile; ?>
            <?php if ($result->num_rows == 0): ?>
            <tr>
                <td colspan="8" class="text-center"><?php echo __('No data found'); ?></td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
$content = ob_get_clean();
require SB.'/admin/'.$sysconf['admin_template']['dir'].'/pop_iframe_tpl.php';
?>