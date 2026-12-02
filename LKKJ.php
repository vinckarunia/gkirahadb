<?php
require_once 'Include/Config.php';
require_once 'Include/Functions.php';

use ChurchCRM\Utils\InputUtils;
use ChurchCRM\Utils\RedirectUtils;

$sPageTitle = "LKKJ";
require_once 'Include/Header.php';

// 1. Tentukan Periode Saat Ini
$baselineYear = 2025; 
$maxHistory = 3;

$currentMonth = date('n');
// $currentYear = date('Y');
$currentYear = 2029;

$currentPeriodStart = ($currentMonth >= 7) ? $currentYear : $currentYear - 1;
$yearsActive = ($currentPeriodStart - $baselineYear) + 1;
$numRowsToShow = min($maxHistory, max(1, $yearsActive));

// 2. Buat Array untuk 3 Periode Terakhir
$periods = [];
for ($i = 0; $i < $numRowsToShow; $i++) {
    $y = $currentPeriodStart - $i;
    $periods[] = [
        'label' => $y . " - " . ($y + 1),
        'cutoff' => ($y + 1) . "-06-30" 
    ];
}

// 3. Fungsi untuk Mengambil Data per Periode
function getStatsByPeriod($cutoffDate) {
    $sSQL = "SELECT source.KelompokUsia, source.Gender, source.status_anggota, source.Jumlah FROM (
        SELECT 
            CASE 
                WHEN status_anggota = 'Baptis' AND usia < 4 THEN '< 4'
                WHEN status_anggota = 'Baptis' AND usia BETWEEN 4 AND 8 THEN '4 - 8'
                WHEN status_anggota = 'Baptis' AND usia BETWEEN 9 AND 12 THEN '9 - 12'
                WHEN status_anggota = 'Baptis' AND usia BETWEEN 13 AND 15 THEN '13 - 15'
                WHEN status_anggota = 'Baptis' AND usia > 15 THEN '> 15'
                WHEN status_anggota = 'Sidi' AND usia < 16 THEN '< 16'
                WHEN status_anggota = 'Sidi' AND usia BETWEEN 16 AND 19 THEN '16 - 19'
                WHEN status_anggota = 'Sidi' AND usia BETWEEN 20 AND 30 THEN '20 - 30'
                WHEN status_anggota = 'Sidi' AND usia BETWEEN 31 AND 39 THEN '31 - 39'
                WHEN status_anggota = 'Sidi' AND usia BETWEEN 40 AND 59 THEN '40 - 59'
                WHEN status_anggota = 'Sidi' AND usia >= 60 THEN '>=60'
                ELSE 'Unknown'
            END AS KelompokUsia,
            CASE WHEN per_Gender = 1 THEN 'P' WHEN per_Gender = 2 THEN 'W' ELSE '?' END AS Gender,
            status_anggota, COUNT(*) AS Jumlah
        FROM (
            SELECT p.per_Gender, 
                   TIMESTAMPDIFF(YEAR, STR_TO_DATE(CONCAT(p.per_BirthYear,'-',p.per_BirthMonth,'-',p.per_BirthDay), '%Y-%m-%d'), '$cutoffDate') AS usia, 
                   l.lst_OptionName AS status_anggota
            FROM person_per p
            JOIN person_custom pc ON p.per_ID = pc.per_ID
            JOIN list_lst l ON l.lst_ID = 24 AND l.lst_OptionID = pc.c2
            WHERE l.lst_OptionName IN ('Baptis', 'Sidi') AND p.per_cls_ID = 1 
            AND p.per_BirthYear IS NOT NULL AND p.per_BirthMonth IS NOT NULL AND p.per_BirthDay IS NOT NULL
        ) AS sub
        GROUP BY KelompokUsia, Gender, status_anggota
    ) AS source";
    
    $rsData = RunQuery($sSQL);
    $data = [];
    while ($row = mysqli_fetch_assoc($rsData)) {
        $data[$row['status_anggota']][$row['KelompokUsia']][$row['Gender']] = $row['Jumlah'];
    }
    return $data;
}
?>

<div class="row">
    <div class="card col-md-12">
  		<div class="card-body">
            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item"><a class="nav-link active" id="nav-item-about" href="#attendance" data-toggle="tab"><?= gettext('Attendance') ?></a></li>
                        <li class="nav-item"><a class="nav-link" id="nav-item-family" href="#offerings" data-toggle="tab"><?= gettext('Offerings') ?></a></li>
                        <li class="nav-item"><a class="nav-link" id="nav-item-timeline" href="#members" data-toggle="tab"><?= gettext('Members') ?></a></li>
                        <li class="nav-item"><a class="nav-link" id="nav-item-workers" href="#workers" data-toggle="tab"><?= gettext('Workers') ?></a></li>
                        <li class="nav-item"><a class="nav-link" id="nav-item-statistical" href="#statistical" data-toggle="tab"><?= gettext('Statistical') ?></a></li>
                    </ul>
                </div>
            <div class="card-body">
                <div class="tab-content">
                    <div class="active tab-pane" id="attendance">
                        <div class="row">
                        </div>
                    </div>
                    <div class="tab-pane" id="offerings">
                        <div class="row">
                        </div>
                    </div>
                    <div class="tab-pane" id="members">
                        <div class="table-responsive">
                            <table class="table table-bordered text-center table-sm" style="font-size: 0.9rem;">
                                <thead class="bg-success text-white">
                                    <tr>
                                        <th rowspan="3" class="align-middle">Tahun Pelayanan</th>
                                        <th colspan="13">ANGGOTA BAPTIS KUDUS ANAK</th>
                                        <th colspan="15">ANGGOTA BAPTIS KUDUS DEWASA / SIDI</th>
                                        <th rowspan="3" class="align-middle">TOTAL<br>Anak + Dewasa</th>
                                    </tr>
                                    <tr>
                                        <th colspan="2">< 4</th>
                                        <th colspan="2">4 - 8</th>
                                        <th colspan="2">9 - 12</th>
                                        <th colspan="2">13 - 15</th>
                                        <th colspan="2">> 15</th>
                                        <th colspan="2">Anak</th>
                                        <th rowspan="2" class="align-middle">Jml.<br>Anak</th>
                                        <th colspan="2">< 16</th>
                                        <th colspan="2">16 - 19</th>
                                        <th colspan="2">20 - 30</th>
                                        <th colspan="2">31 - 39</th>
                                        <th colspan="2">40 - 59</th>
                                        <th colspan="2">>=60</th>
                                        <th colspan="2">Dewasa/Sidi</th>
                                        <th rowspan="2" class="align-middle">Jml.<br>Dewasa</th>
                                    </tr>
                                    <tr>
                                        <th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th>
                                        <th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th><th>P</th><th>W</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Helper function untuk ambil data
                                    function getData($data, $status, $usia, $gender) {
                                        return isset($data[$status][$usia][$gender]) ? $data[$status][$usia][$gender] : 0;
                                    }

                                    $baptis_usia = ['< 4', '4 - 8', '9 - 12', '13 - 15', '> 15'];
                                    $sidi_usia = ['< 16', '16 - 19', '20 - 30', '31 - 39', '40 - 59', '>=60'];

                                    // LOOP UNTUK 3 PERIODE
                                    foreach ($periods as $p_info): 
                                        $stats = getStatsByPeriod($p_info['cutoff']);
                                        $totalAnakP = 0; $totalAnakW = 0;
                                        $totalSidiP = 0; $totalSidiW = 0;
                                    ?>
                                    <tr>
                                        <td class="font-weight-bold"><?= $p_info['label'] ?></td>
                                        
                                        <?php 
                                        foreach ($baptis_usia as $u) {
                                            $p = getData($stats, 'Baptis', $u, 'P');
                                            $w = getData($stats, 'Baptis', $u, 'W');
                                            $totalAnakP += $p; $totalAnakW += $w;
                                            echo "<td>$p</td><td>$w</td>";
                                        } 
                                        ?>
                                        <td class="bg-light"><b><?= $totalAnakP ?></b></td>
                                        <td class="bg-light"><b><?= $totalAnakW ?></b></td>
                                        <td class="bg-info text-white"><b><?= $totalAnakP + $totalAnakW ?></b></td>

                                        <?php 
                                        foreach ($sidi_usia as $u) {
                                            $p = getData($stats, 'Sidi', $u, 'P');
                                            $w = getData($stats, 'Sidi', $u, 'W');
                                            $totalSidiP += $p; $totalSidiW += $w;
                                            echo "<td>$p</td><td>$w</td>";
                                        } 
                                        ?>
                                        <td class="bg-light"><b><?= $totalSidiP ?></b></td>
                                        <td class="bg-light"><b><?= $totalSidiW ?></b></td>
                                        <td class="bg-info text-white"><b><?= $totalSidiP + $totalSidiW ?></b></td>
                                        
                                        <td class="bg-primary text-white"><b><?= ($totalAnakP + $totalAnakW) + ($totalSidiP + $totalSidiW) ?></b></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane" id="workers">
                        <div class="row">
                        </div>
                    </div>
                    <div class="tab-pane" id="statistical">
                        <div class="row">
                        </div>
                    </div>
                </div>
            </div>
  		</div>
	</div>
</div>

<?php require_once 'Include/Footer.php'; ?>