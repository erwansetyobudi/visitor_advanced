<?php
/*
 * File: admin_education.php
 * Created on Sun May 31 2026
 * Last Updated: Sun May 31 2026 2:31:19 PM
 * Author: Erwan Setyo Budi
 * Email: erwans818@gmail.com
 * License: The GNU General Public License, Version 3 (GPL-3.0) - Copyright (C) 2026 Erwan Setyo Budi. This program is free software.
 */


defined('INDEX_AUTH') OR die('Direct access not allowed!');

// IP based access limitation
require LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-bibliography');

// start the session
require SB . 'admin/default/session.inc.php';
require SIMBIO . 'simbio_GUI/table/simbio_table.inc.php';
require SIMBIO . 'simbio_GUI/form_maker/simbio_form_table_AJAX.inc.php';
require SIMBIO . 'simbio_GUI/paging/simbio_paging.inc.php';
require SIMBIO . 'simbio_DB/datagrid/simbio_dbgrid.inc.php';
require SIMBIO . 'simbio_DB/simbio_dbop.inc.php';

// privileges checking
$can_read  = utility::havePrivilege('master_file', 'r');
$can_write = utility::havePrivilege('master_file', 'w');

if (!$can_read) {
    die('<div class="errorBox">'.__('You don\'t have enough privileges to access this area!').'</div>');
}

$plugin_id  = $_GET['id']  ?? '';
$plugin_mod = $_GET['mod'] ?? '';

$selfUrl = pluginUrl(reset: true);
$selfUrlWithQuery = $selfUrl . (($_SERVER['QUERY_STRING'] ?? '') ? '&'.$_SERVER['QUERY_STRING'] : '');

/* =========================
 * SAVE / UPDATE
 * ========================= */
if (isset($_POST['saveData']) && $can_write) {
    $educationList = trim(strip_tags($_POST['education_list'] ?? ''));
    $sortOrder = intval($_POST['sort_order'] ?? 0);
    $isActive = intval($_POST['is_active'] ?? 0); // Changed from checkbox to select
    $educationId = intval($_POST['education_id'] ?? 0);

    if ($educationList === '') {
        utility::jsToastr(__('Visitor Education'), __('Education level can\'t be empty'), 'error');
        exit();
    }

    $data = [
        'education_list' => $dbs->escape_string($educationList),
        'sort_order' => $sortOrder,
        'is_active' => $isActive
    ];

    $now = date('Y-m-d H:i:s');
    $sql_op = new simbio_dbop($dbs);

    $query_str = $_POST['lastQueryStr'] ?? ('id='.$plugin_id.'&mod='.$plugin_mod);

    if (!empty($_POST['updateRecordID'])) {
        unset($data['input_date']);
        $updateRecordID = $dbs->escape_string(trim($_POST['updateRecordID']));
        $update = $sql_op->update('visitor_education', $data, "education_id='{$updateRecordID}'");

        if ($update) {
            utility::jsToastr(__('Visitor Education'), __('Education Data Successfully Updated'), 'success');
        } else {
            utility::jsToastr(__('Visitor Education'), __('Update failed')."\n".$sql_op->error, 'error');
        }

        echo '<script>parent.$("#mainContent").simbioAJAX("'.$selfUrl.'&'.$query_str.'");</script>';
        exit();
    }

    $data['input_date'] = $now;
    $insert = $sql_op->insert('visitor_education', $data);
    if ($insert) {
        utility::jsToastr(__('Visitor Education'), __('New Education Data Successfully Saved'), 'success');
    } else {
        utility::jsToastr(__('Visitor Education'), __('Insert failed')."\n".$sql_op->error, 'error');
    }

    echo '<script>parent.$("#mainContent").simbioAJAX("'.$selfUrl.'&'.$query_str.'");</script>';
    exit();
}

/* =========================
 * DELETE
 * ========================= */
if (isset($_POST['itemID']) && isset($_POST['itemAction']) && $can_write) {
    $sql_op = new simbio_dbop($dbs);
    $error_num = 0;

    if (!is_array($_POST['itemID'])) {
        $_POST['itemID'] = [$dbs->escape_string(trim($_POST['itemID']))];
    }

    foreach ($_POST['itemID'] as $itemID) {
        $itemID = $dbs->escape_string(trim($itemID));

        // Check if education is used in visitor_count
        $check = $dbs->query("SELECT 1 FROM visitor_count WHERE education_id='{$itemID}' LIMIT 1");
        if ($check && $check->num_rows > 0) {
            utility::jsToastr(__('Visitor Education'), __('Education level is still used in visitor records, cannot delete'), 'error');
            exit();
        }

        if (!$sql_op->delete('visitor_education', "education_id='{$itemID}'")) {
            $error_num++;
        }
    }

    utility::jsToastr(__('Visitor Education'), $error_num ? __('Some data not deleted') : __('All data deleted'));

    echo '<script>parent.$("#mainContent").simbioAJAX("'.$selfUrl.'&id='.$plugin_id.'&mod='.$plugin_mod.'");</script>';
    exit();
}

/* =========================
 * UI HEADER
 * ========================= */
?>
<div class="menuBox">
    <div class="menuBoxInner masterFileIcon">
        <div class="per_title"><h2><?php echo __('Visitor Education'); ?></h2></div>
        <div class="sub_section">
            <div class="btn-group">
                <a href="<?php echo $selfUrl; ?>" class="btn btn-default"><?php echo __('Education List'); ?></a>
                <a href="<?php echo $selfUrl; ?>&action=detail" class="btn btn-default"><?php echo __('Add New Education'); ?></a>
            </div>
            <form action="<?php echo $selfUrl; ?>" method="get" class="form-inline">
                <?php echo __('Search'); ?>
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($plugin_id); ?>">
                <input type="hidden" name="mod" value="<?php echo htmlspecialchars($plugin_mod); ?>">
                <input type="text" name="keywords" class="form-control col-md-3" value="<?php echo htmlspecialchars($_GET['keywords'] ?? ''); ?>">
                <input type="submit" value="<?php echo __('Search'); ?>" class="s-btn btn btn-default">
            </form>
        </div>
    </div>
</div>

<?php
/* =========================
 * FORM DETAIL
 * ========================= */
if (isset($_POST['detail']) || (isset($_GET['action']) && $_GET['action'] === 'detail')) {
    if (!$can_write) {
        die('<div class="errorBox">'.__('No write access').'</div>');
    }

    $itemID = $dbs->escape_string($_POST['itemID'] ?? '');
    $rec_q = $dbs->query("SELECT * FROM visitor_education WHERE education_id='{$itemID}'");
    $rec_d = $rec_q ? $rec_q->fetch_assoc() : [];

    $form = new simbio_form_table_AJAX('mainForm', $selfUrlWithQuery, 'post');
    $form->addHidden('lastQueryStr', $_SERVER['QUERY_STRING'] ?? '');

    $form->table_attr = 'id="dataList" class="s-table table"';
    $form->table_header_attr = 'class="alterCell font-weight-bold"';
    $form->table_content_attr = 'class="alterCell2"';

    if ($rec_q && $rec_q->num_rows > 0) {
        $form->edit_mode = true;
        $form->record_id = $itemID;
        $form->record_title = $rec_d['education_list'] ?? '';
        $form->submit_button_attr = 'name="saveData" value="'.__('Update').'" class="s-btn btn btn-primary"';
    } else {
        $form->submit_button_attr = 'name="saveData" value="'.__('Save').'" class="s-btn btn btn-default"';
    }

    $form->addHidden('id', $plugin_id);
    $form->addHidden('mod', $plugin_mod);

    if (!empty($form->edit_mode)) {
        $form->addTextField('text', 'education_id', __('Education ID'), $rec_d['education_id'] ?? '', 'style="width:20%;" class="form-control" readonly');
    } else {
        $form->addHidden('education_id', '0');
    }

    $form->addTextField('text', 'education_list', __('Education Level').'*', $rec_d['education_list'] ?? '', 'style="width:60%;" class="form-control"');
    $form->addTextField('text', 'sort_order', __('Sort Order'), $rec_d['sort_order'] ?? '0', 'style="width:20%;" class="form-control"');
    
    // PERBAIKAN: Menggunakan Select List (Dropdown) seperti contoh subject_type
    // Membuat array options untuk status
    $status_options = array(
        array('1', __('Active')),
        array('0', __('Inactive'))
    );
    
    // Mengambil nilai yang tersimpan (default: 1 untuk aktif)
    $selected_status = isset($rec_d['is_active']) ? $rec_d['is_active'] : '1';
    
    // Menambahkan select list ke form
    $form->addSelectList('is_active', __('Status'), $status_options, $selected_status, 'class="form-control" style="width:auto;"');

    echo $form->printOut();
    return;
}

/* =========================
 * LIST
 * ========================= */
$table_spec = 'visitor_education';
$datagrid = new simbio_datagrid();

$datagrid->setSQLColumn(
    'education_id',
    'education_id AS \''.__('ID').'\'',
    'education_list AS \''.__('Education Level').'\'',
    'sort_order AS \''.__('Sort Order').'\'',
    'IF(is_active=1, \'<span class="text-green">Active</span>\', \'<span class="text-red">Inactive</span>\') AS \''.__('Status').'\'',
    'input_date AS \''.__('Input Date').'\''
);

$datagrid->setSQLorder('sort_order ASC, education_list ASC');

if (!empty($_GET['keywords'])) {
    $keywords = utility::filterData('keywords', 'get', true, true, true);
    $datagrid->setSQLCriteria("education_list LIKE '%{$keywords}%'");
}

$datagrid->table_attr = 'id="dataList" class="s-table table"';
$datagrid->table_header_attr = 'class="dataListHeader" style="font-weight:bold;"';
$datagrid->chbox_form_URL = $selfUrl;

echo $datagrid->createDataGrid($dbs, $table_spec, 20, ($can_read && $can_write));
?>