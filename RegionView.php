<?php
/**
 * RegionView.php
 *
 * Halaman kustom untuk memfilter jemaat berdasarkan Wilayah.
 * Menampilkan statistik komprehensif dan Tabel Data dengan fitur Ekspor (Excel, CSV, dll).
 */

require_once 'Include/Config.php';
require_once 'Include/Functions.php';

use ChurchCRM\Utils\InputUtils;
use ChurchCRM\Utils\MiscUtils;
use ChurchCRM\dto\SystemURLs;

$sPageTitle = gettext('Search People by Region');
require_once 'Include/Header.php';

// =========================================================================
// 1. Inisialisasi Data Dropdown
// =========================================================================
$sSQLRegionList = "SELECT lst_OptionID, lst_OptionName FROM list_lst WHERE lst_ID = 31 ORDER BY lst_OptionSequence";
$rsRegionList   = RunQuery($sSQLRegionList);

$peopleData = [];
$selectedRegion = -1;
$uniqueFamilies = []; 
$stats = [
    'gender' => ['Male' => 0, 'Female' => 0, 'Unknown' => 0],
    'classification' => []
];

// =========================================================================
// 2. Logika Pemrosesan Form & Query
// =========================================================================
if (isset($_POST['Search'])) {
    $selectedRegion = InputUtils::legacyFilterInput($_POST['RegionID'], 'int');

    if ($selectedRegion > 0) {
        $sSQL = "SELECT a.per_ID, a.per_FirstName, a.per_LastName, a.per_fam_ID,
                        a.per_BirthDay, a.per_BirthMonth, a.per_BirthYear,
                        a.per_Gender, a.per_cls_ID,
                        cls.lst_OptionName AS ClassificationName,
                        a.per_Address1, a.per_Address2, a.per_City, a.per_State, a.per_Zip, a.per_Country,
                        f.fam_Address1, f.fam_Address2, f.fam_City, f.fam_State, f.fam_Zip, f.fam_Country
                 FROM person_per a
                 LEFT JOIN family_fam f ON a.per_fam_ID = f.fam_ID
                 LEFT JOIN person_custom c ON a.per_ID = c.per_ID
                 LEFT JOIN list_lst cls ON a.per_cls_ID = cls.lst_OptionID AND cls.lst_ID = 1
                 WHERE c.c17 = " . $selectedRegion . "
                 ORDER BY a.per_LastName, a.per_FirstName";
        
        $results = RunQuery($sSQL);

        while ($row = mysqli_fetch_array($results)) {
            $peopleData[] = $row;
            if ($row['per_fam_ID'] > 0) {
                $uniqueFamilies[$row['per_fam_ID']] = true;
            }
            if ($row['per_Gender'] == 1) $stats['gender']['Male']++;
            elseif ($row['per_Gender'] == 2) $stats['gender']['Female']++;
            else $stats['gender']['Unknown']++;

            $clsName = $row['ClassificationName'] ?: gettext('Unassigned');
            if (!isset($stats['classification'][$clsName])) {
                $stats['classification'][$clsName] = 0;
            }
            $stats['classification'][$clsName]++;
        }
    }
}
?>

<div class="card card-primary">
    <div class="card-body">
        <form method="post" action="RegionView.php">
            <div class="row">
                <div class="col-md-10">
                    <div class="form-group">
                        <label><?= gettext('Select Region') ?></label>
                        <select name="RegionID" class="form-control select2" style="width: 100%;">
                            <option value="0" disabled <?= ($selectedRegion == -1) ? 'selected' : '' ?>>-- <?= gettext('Select a Region') ?> --</option>
                            <?php 
                            mysqli_data_seek($rsRegionList, 0);
                            while ($row = mysqli_fetch_array($rsRegionList)) {
                                echo '<option value="'.$row['lst_OptionID'].'" '.($selectedRegion == $row['lst_OptionID'] ? 'selected':'').'>'.$row['lst_OptionName'].'</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <label>&nbsp;</label>
                    <button type="submit" name="Search" class="btn btn-primary btn-block"><i class="fa fa-search"></i> <?= gettext('Search') ?></button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($peopleData)): ?>
    <div class="row">
        <div class="col-md-3 col-sm-6 col-xs-12">
          <div class="info-box bg-aqua">
            <span class="info-box-icon"><i class="fa fa-users"></i></span>
            <div class="info-box-content">
              <span class="info-box-text"><?= gettext('People') ?></span>
              <span class="info-box-number"><?= count($peopleData) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
          <div class="info-box bg-green">
            <span class="info-box-icon"><i class="fa fa-home"></i></span>
            <div class="info-box-content">
              <span class="info-box-text"><?= gettext('Families') ?></span>
              <span class="info-box-number"><?= count($uniqueFamilies) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
          <div class="info-box bg-blue">
            <span class="info-box-icon"><i class="fa fa-mars"></i></span>
            <div class="info-box-content">
              <span class="info-box-text"><?= gettext('Male') ?></span>
              <span class="info-box-number"><?= $stats['gender']['Male'] ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
          <div class="info-box bg-red"> <span class="info-box-icon"><i class="fa fa-venus"></i></span>
            <div class="info-box-content">
              <span class="info-box-text"><?= gettext('Female') ?></span>
              <span class="info-box-number"><?= $stats['gender']['Female'] ?></span>
            </div>
          </div>
        </div>
    </div>

    <div class="card card-default">
        <div class="card-header">
            <h3 class="card-title"><i class="fa fa-pie-chart"></i> <?= gettext('Classification Breakdown') ?></h3>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($stats['classification'] as $name => $count): ?>
                <div class="col-md-2 col-sm-4 col-6">
                    <div class="description-block border-right">
                        <h5 class="description-header"><?= $count ?></h5>
                        <span class="description-text text-muted" style="font-size: 10px;"><?= strtoupper($name) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card card-info">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover data-table" id="region-results-table" width="100%">
                    <thead>
                        <tr>
                            <th><?= gettext('Name') ?></th>
                            <th><?= gettext('Age') ?></th>
                            <th><?= gettext('Gender') ?></th>
                            <th><?= gettext('Classification') ?></th>
                            <th><?= gettext('Address') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($peopleData as $row): 
                        $age = !empty($row['per_BirthYear']) ? MiscUtils::FormatAge($row['per_BirthMonth'], $row['per_BirthDay'], $row['per_BirthYear'], 0) : "N/A";
                        $genderText = ($row['per_Gender'] == 1) ? "Male" : (($row['per_Gender'] == 2) ? "Female" : "Not Set");
                        
                        $sAddress1 = ""; $sAddress2 = "";
                        SelectWhichAddress($sAddress1, $sAddress2, $row['per_Address1'], $row['per_Address2'], $row['fam_Address1'], $row['fam_Address2'], false);
                        $sCity = SelectWhichInfo($row['per_City'], $row['fam_City'], false);
                        
                        $plaintextMailingAddress = $sAddress1 . ($sAddress2 ? " " . $sAddress2 : "") . ($sCity ? ", " . $sCity : "");
                        $formattedMailingAddress = $sAddress1 . ($sAddress2 ? "<br>" . $sAddress2 : "") . ($sCity ? ", " . $sCity : "");
                    ?>
                        <tr>
                            <td>
                                <a href="PersonView.php?PersonID=<?= $row['per_ID'] ?>">
                                    <strong><?= $row['per_FirstName'] . " " . $row['per_LastName'] ?></strong>
                                </a>
                            </td>
                            <td><?= $age ?></td>
                            <td><?= $genderText ?></td>
                            <td><?= $row['ClassificationName'] ?: "Unassigned" ?></td>
                            <td>
                                <?php if (!empty($plaintextMailingAddress)): ?>
                                    <a href="https://maps.google.com/?q=?q=<?= urlencode($plaintextMailingAddress) ?>" target="_blank">
                                        <?= $formattedMailingAddress ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    $(document).ready(function() {
        $("#region-results-table").DataTable({
            "dom": 'T<"clear">lBfrtip', // Konfigurasi posisi tombol (B)
            "buttons": [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ],
            "responsive": true,
            "language": {
                "url": "<?= SystemURLs::getRootPath() ?>/locale/datatables/<?= $sSystemLocale ?>.json"
            }
        });
    });
</script>

<?php require_once 'Include/Footer.php'; ?>