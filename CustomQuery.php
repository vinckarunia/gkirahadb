<?php
require_once 'Include/Config.php';
require_once 'Include/Functions.php';

use ChurchCRM\Utils\InputUtils;
use ChurchCRM\dto\SystemURLs; // Ditambahkan untuk path bahasa

$sPageTitle = gettext("Custom Query");
require_once 'Include/Header.php';

// =========================================================================
// 1. DATA MASTER & MAPPING
// =========================================================================
$sSQLCustomMaster = "SELECT custom_Field, custom_Name, custom_Special, type_ID FROM person_custom_master ORDER BY custom_Order";
$rsCustomMaster = RunQuery($sSQLCustomMaster);
$allFields = [];

$allFields['per_fullname'] = ['name' => gettext('Full Name'), 'type' => 'text', 'prefix' => 'p.'];
$allFields['per_cls_id']   = ['name' => gettext('Classification'), 'type' => 'list', 'list_id' => 1, 'prefix' => 'p.'];
$allFields['per_gender']   = ['name' => gettext('Gender'), 'type' => 'list', 'list_id' => 'gender', 'prefix' => 'p.'];
$allFields['fam_address1'] = ['name' => gettext('Address'), 'type' => 'text', 'prefix' => 'f.'];
$allFields['per_birthday'] = ['name' => gettext('Birthday'), 'type' => 'date', 'prefix' => 'p.'];

while ($row = mysqli_fetch_array($rsCustomMaster)) {
    $type = ($row['type_ID'] == 12) ? 'list' : (($row['type_ID'] == 2) ? 'date' : 'text');
    $allFields[$row['custom_Field']] = [
        'name' => $row['custom_Name'],
        'type' => $type,
        'list_id' => $row['custom_Special'],
        'prefix' => 'c.'
    ];
}

$sSQLLists = "SELECT lst_ID, lst_OptionID, lst_OptionName FROM list_lst ORDER BY lst_ID, lst_OptionSequence";
$rsLists = RunQuery($sSQLLists);
$listOptions = [];
while ($row = mysqli_fetch_array($rsLists)) {
    $listOptions[$row['lst_ID']][$row['lst_OptionID']] = $row['lst_OptionName'];
}
$listOptions['gender'] = [1 => gettext('Male'), 2 => gettext('Female')];

// =========================================================================
// 2. LOGIKA GENERATOR QUERY
// =========================================================================
$results = null;
$selectedCols = $_POST['cols'] ?? ['per_fullname', 'c17', 'per_cls_id'];

if (isset($_POST['RunQuery'])) {
    $selectParts = ["p.per_id"];
    foreach ($selectedCols as $col) {
        if ($col == 'per_fullname') $selectParts[] = "CONCAT(p.per_FirstName, ' ', p.per_MiddleName, ' ', p.per_LastName) AS per_fullname";
        elseif ($col == 'per_birthday') $selectParts[] = "CONCAT(p.per_BirthYear, '-', p.per_BirthMonth, '-', p.per_BirthDay) AS per_birthday";
        else $selectParts[] = $allFields[$col]['prefix'] . $col;
    }

    $whereClause = " 1=1 ";
    if (!empty($_POST['f_field'])) {
        foreach ($_POST['f_field'] as $key => $field) {
            if (empty($field)) continue;
            $op = $_POST['f_op'][$key];
            $val = InputUtils::legacyFilterInput($_POST['f_val'][$key]);
            
            if ($val !== "") {
                $dbField = ($field == 'per_fullname') ? "CONCAT(p.per_FirstName, ' ', p.per_LastName)" : $allFields[$field]['prefix'].$field;
                if ($op == 'LIKE') $whereClause .= " AND $dbField LIKE '%$val%' ";
                else $whereClause .= " AND $dbField $op '$val' ";
            }
        }
    }

    $sSQL = "SELECT " . implode(', ', $selectParts) . " 
             FROM person_per p
             LEFT JOIN person_custom c ON p.per_id = c.per_id
             LEFT JOIN family_fam f ON p.per_fam_id = f.fam_id
             WHERE $whereClause";
    $results = RunQuery($sSQL);
}
?>

<div class="card card-primary card-outline">
    <div class="card-header with-border">
        <h3 class="card-title"><i class="fa fa-filter"></i> <?= gettext('Query Builder') ?></h3>
    </div>
    <form method="post" id="queryForm">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 border-right">
                    <h5><?= gettext('1. Select Columns') ?></h5>
                    <div style="height: 250px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 4px;">
                        <?php foreach ($allFields as $id => $meta): ?>
                            <div class="checkbox">
                                <label><input type="checkbox" name="cols[]" value="<?= $id ?>" <?= in_array($id, $selectedCols) ? 'checked' : '' ?>> <?= $meta['name'] ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="col-md-8">
                    <h5><?= gettext('2. Filter Conditions') ?></h5>
                    <div id="filter-container"></div>
                    <button type="button" class="btn btn-default btn-sm" onclick="addFilterRow()"><i class="fa fa-plus"></i> <?= gettext('Add Condition') ?></button>
                </div>
            </div>
        </div>
        <div class="card-footer text-right">
            <button type="submit" name="RunQuery" class="btn btn-primary"><i class="fa fa-play"></i> <?= gettext('Run Report') ?></button>
        </div>
    </form>
</div>

<?php if ($results): ?>
<div class="card card-info">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover data-table" id="resTable" width="100%">
                <thead>
                    <tr>
                        <?php foreach ($selectedCols as $col) echo "<th>" . $allFields[$col]['name'] . "</th>"; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_array($results)): ?>
                        <tr>
                            <?php foreach ($selectedCols as $col): 
                                $val = $row[$col];
                                if ($allFields[$col]['type'] == 'list') {
                                    $listID = $allFields[$col]['list_id'];
                                    $val = $listOptions[$listID][$val] ?? $val;
                                }
                            ?>
                                <td><?= $val ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const fieldMeta = <?= json_encode($allFields) ?>;
const listOptions = <?= json_encode($listOptions) ?>;

function addFilterRow() {
    const id = Date.now();
    let html = `
    <div class="row form-group" id="row_${id}">
        <div class="col-md-4">
            <select name="f_field[]" class="form-control select2" onchange="updateValueInput(${id}, this.value)">
                <option value="">-- <?= gettext('Select Field') ?> --</option>
                <?php foreach ($allFields as $id => $meta) echo "<option value='$id'>".$meta['name']."</option>"; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="f_op[]" class="form-control">
                <option value="=">=</option>
                <option value="LIKE">Contains</option>
                <option value="!=">!=</option>
                <option value=">">></option>
                <option value="<"><</option>
            </select>
        </div>
        <div class="col-md-5" id="val_container_${id}">
            <input type="text" name="f_val[]" class="form-control" placeholder="Value...">
        </div>
        <div class="col-md-1 text-center">
            <button type="button" class="btn btn-danger btn-sm" onclick="$('#row_${id}').remove()"><i class="fa fa-times"></i></button>
        </div>
    </div>`;
    $('#filter-container').append(html);
    $('.select2').select2(); // Aktifkan select2 untuk dropdown baru
}

function updateValueInput(id, fieldKey) {
    const meta = fieldMeta[fieldKey];
    const container = $('#val_container_' + id);
    
    if (meta && meta.type === 'list') {
        let options = listOptions[meta.list_id];
        let selectHtml = `<select name="f_val[]" class="form-control select2">`;
        for (let optId in options) {
            selectHtml += `<option value="${optId}">${options[optId]}</option>`;
        }
        selectHtml += `</select>`;
        container.html(selectHtml);
        $('.select2').select2();
    } else if (meta && meta.type === 'date') {
        container.html(`<input type="date" name="f_val[]" class="form-control">`);
    } else {
        container.html(`<input type="text" name="f_val[]" class="form-control" placeholder="Value...">`);
    }
}

$(document).ready(function() {
    addFilterRow();
    
    // Konfigurasi DataTables Khas ChurchCRM
    var dataTableConfig = {
        "dom": 'T<"clear">lBfrtip', // Tata letak tombol ekspor dan filter
        "buttons": [
            'copy', 'csv', 'excel', 'pdf', 'print'
        ],
        "responsive": true,
        "language": {
            // Mengambil file bahasa otomatis sesuai settingan ChurchCRM
            "url": "<?= SystemURLs::getRootPath() ?>/locale/datatables/<?= $sSystemLocale ?>.json"
        },
        "order": [[0, "asc"]],
        "pageLength": 25
    };
    
    $("#resTable").DataTable(dataTableConfig);
});
</script>

<?php require_once 'Include/Footer.php'; ?>