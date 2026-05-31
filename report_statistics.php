<?php
/*
 * File: report_statistics.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:32:41 PM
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

// Cache settings
$cache_dir = SB.'files/cache/';
$cache_duration = 7 * 24 * 60 * 60;

if (!is_dir($cache_dir)) {
    @mkdir($cache_dir, 0755, true);
}

function getStatsFromCache($cache_dir, $year) {
    $file = $cache_dir . 'visitor_stats_' . $year . '.json';
    if (file_exists($file) && (time() - filemtime($file)) < 7 * 24 * 60 * 60) {
        return json_decode(file_get_contents($file), true);
    }
    return null;
}

function saveStatsToCache($cache_dir, $year, $data) {
    file_put_contents($cache_dir . 'visitor_stats_' . $year . '.json', json_encode($data));
}

// Handle export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="visitor_stats_' . $year . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    fputcsv($output, ['Month', 'Members', 'Non Members', 'Groups', 'Total']);
    
    for ($m = 1; $m <= 12; $m++) {
        $month = str_pad($m, 2, '0', STR_PAD_LEFT);
        // PERBAIKAN: Menggunakan backtick untuk reserved keyword 'groups'
        $sql = "SELECT 
                    SUM(CASE WHEN visitor_type = 'member' THEN 1 ELSE 0 END) as members,
                    SUM(CASE WHEN visitor_type = 'non_member' THEN 1 ELSE 0 END) as non_members,
                    SUM(CASE WHEN visitor_type = 'group' THEN 1 ELSE 0 END) as `groups`,
                    COUNT(*) as total
                FROM visitor_count 
                WHERE YEAR(checkin_date) = $year AND MONTH(checkin_date) = $month";
        $result = $dbs->query($sql)->fetch_assoc();
        
        $month_name = date('F', mktime(0, 0, 0, $m, 1));
        fputcsv($output, [$month_name, $result['members'], $result['non_members'], $result['groups'], $result['total']]);
    }
    
    fclose($output);
    exit;
}

if (!$reportView) {
    $current_year = date('Y');
?>
<div class="per_title">
    <h2><?php echo __('Visitor Statistics Report'); ?></h2>
</div>

<div class="infoBox">
    <?php echo __('Visitor statistics by month and year'); ?>
</div>

<div class="sub_section">
    <form method="get" action="<?php echo $buildUrl(['reportView' => 'true']); ?>" target="reportView" class="form-inline">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($plugin_id); ?>" />
        <input type="hidden" name="mod" value="<?php echo htmlspecialchars($plugin_mod); ?>" />
        <input type="hidden" name="reportView" value="true" />
        
        <div class="form-group mr-2">
            <label class="mr-2"><?php echo __('Year'); ?></label>
            <select name="year" class="form-control">
                <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                <option value="<?php echo $y; ?>" <?php echo $y == $current_year ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        
        <input type="submit" name="applyFilter" class="btn btn-primary" value="<?php echo __('Show Report'); ?>" />
    </form>
</div>

<iframe name="reportView" id="reportView" 
        src="<?php echo $buildUrl(['reportView' => 'true', 'year' => $current_year]); ?>"
        frameborder="0" style="width:100%; min-height:600px;"></iframe>
<?php
    exit;
}

// Report View Mode
ob_start();

$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Try to get from cache
$stats_data = getStatsFromCache($cache_dir, $year);
if (!$stats_data) {
    $stats_data = [];
    for ($m = 1; $m <= 12; $m++) {
        $month = str_pad($m, 2, '0', STR_PAD_LEFT);
        // PERBAIKAN: Menggunakan backtick untuk reserved keyword 'groups'
        $sql = "SELECT 
                    SUM(CASE WHEN visitor_type = 'member' THEN 1 ELSE 0 END) as members,
                    SUM(CASE WHEN visitor_type = 'non_member' THEN 1 ELSE 0 END) as non_members,
                    SUM(CASE WHEN visitor_type = 'group' THEN 1 ELSE 0 END) as `groups`,
                    COUNT(*) as total
                FROM visitor_count 
                WHERE YEAR(checkin_date) = $year AND MONTH(checkin_date) = $month";
        $result = $dbs->query($sql)->fetch_assoc();
        $stats_data[$m] = $result;
    }
    saveStatsToCache($cache_dir, $year, $stats_data);
}

// Get totals by purpose
$purpose_sql = "SELECT va.answer_list, COUNT(vc.visitor_id) as total 
                FROM visitor_count vc 
                LEFT JOIN visitor_answers va ON vc.answer_id = va.answer_id 
                WHERE YEAR(vc.checkin_date) = $year 
                GROUP BY vc.answer_id 
                ORDER BY total DESC";
$purposes = $dbs->query($purpose_sql);

// Get totals by education
$edu_sql = "SELECT ve.education_list, COUNT(vc.visitor_id) as total 
            FROM visitor_count vc 
            LEFT JOIN visitor_education ve ON vc.education_id = ve.education_id 
            WHERE YEAR(vc.checkin_date) = $year AND vc.visitor_type != 'member'
            GROUP BY vc.education_id 
            ORDER BY total DESC";
$educations = $dbs->query($edu_sql);

// Get totals by work
$work_sql = "SELECT vw.works_list, COUNT(vc.visitor_id) as total 
             FROM visitor_count vc 
             LEFT JOIN visitor_works vw ON vc.work_id = vw.work_id 
             WHERE YEAR(vc.checkin_date) = $year AND vc.visitor_type != 'member'
             GROUP BY vc.work_id 
             ORDER BY total DESC";
$works = $dbs->query($work_sql);

$total_all = array_sum(array_column($stats_data, 'total'));
?>

<div class="mb-3">
    <div class="row">
        <div class="col-md-4">
            <div class="infoBox text-center">
                <h3><?php echo $total_all; ?></h3>
                <p><?php echo __('Total Visitors'); ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="infoBox text-center" style="background:#e8f5e9;">
                <h3><?php echo array_sum(array_column($stats_data, 'members')); ?></h3>
                <p><?php echo __('Total Members'); ?></p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="infoBox text-center" style="background:#fff3e0;">
                <h3><?php echo array_sum(array_column($stats_data, 'non_members')) + array_sum(array_column($stats_data, 'groups')); ?></h3>
                <p><?php echo __('Total Guests'); ?></p>
            </div>
        </div>
    </div>
</div>

<div class="btn-group mb-3">
    <a href="<?php echo $buildUrl(['export' => 'csv', 'year' => $year]); ?>" class="btn btn-success btn-sm">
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
                <th><?php echo __('Month'); ?></th>
                <th><?php echo __('Members'); ?></th>
                <th><?php echo __('Non Members'); ?></th>
                <th><?php echo __('Groups'); ?></th>
                <th><?php echo __('Total'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php
            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $grand_total = ['members' => 0, 'non_members' => 0, 'groups' => 0, 'total' => 0];
            
            foreach ($stats_data as $m => $data):
                $grand_total['members'] += $data['members'];
                $grand_total['non_members'] += $data['non_members'];
                $grand_total['groups'] += $data['groups'];
                $grand_total['total'] += $data['total'];
            ?>
            <tr>
                <td><strong><?php echo $months[$m-1]; ?></strong></td>
                <td><?php echo $data['members']; ?></td>
                <td><?php echo $data['non_members']; ?></td>
                <td><?php echo $data['groups']; ?></td>
                <td><strong><?php echo $data['total']; ?></strong></td>
            </tr>
            <?php endforeach; ?>
            <tr class="table-warning">
                <td><strong><?php echo __('TOTAL'); ?></strong></td>
                <td><strong><?php echo $grand_total['members']; ?></strong></td>
                <td><strong><?php echo $grand_total['non_members']; ?></strong></td>
                <td><strong><?php echo $grand_total['groups']; ?></strong></td>
                <td><strong><?php echo $grand_total['total']; ?></strong></td>
            </tr>
        </tbody>
    </table>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <h4><?php echo __('Visitor by Purpose'); ?></h4>
        <div class="table-responsive">
            <table class="s-table table table-bordered">
                <thead>
                    <tr class="table-info">
                        <th><?php echo __('Purpose'); ?></th>
                        <th><?php echo __('Total'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $purposes->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['answer_list'] ?: 'Not specified'); ?></td>
                        <td><?php echo $row['total']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="col-md-6">
        <h4><?php echo __('Visitor by Education (Non Members)'); ?></h4>
        <div class="table-responsive">
            <table class="s-table table table-bordered">
                <thead>
                    <tr class="table-info">
                        <th><?php echo __('Education'); ?></th>
                        <th><?php echo __('Total'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $educations->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['education_list'] ?: 'Not specified'); ?></td>
                        <td><?php echo $row['total']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <h4 class="mt-3"><?php echo __('Visitor by Work (Non Members)'); ?></h4>
        <div class="table-responsive">
            <table class="s-table table table-bordered">
                <thead>
                    <tr class="table-info">
                        <th><?php echo __('Work'); ?></th>
                        <th><?php echo __('Total'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $works->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['works_list'] ?: 'Not specified'); ?></td>
                        <td><?php echo $row['total']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require SB.'/admin/'.$sysconf['admin_template']['dir'].'/pop_iframe_tpl.php';
?>