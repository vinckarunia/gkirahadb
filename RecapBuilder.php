    <?php
    require_once 'Include/Config.php';
    require_once 'Include/Functions.php';

    use ChurchCRM\Utils\InputUtils;
    use ChurchCRM\Utils\RedirectUtils;

    $sPageTitle = "Recap Builder";
    require_once 'Include/Header.php';

    // Menangkap input dari POST [cite: 27, 28]
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $targetField = isset($_POST['TargetField']) ? InputUtils::legacyFilterInput($_POST['TargetField']) : "";
        $groupTitle  = isset($_POST['GroupTitle']) ? InputUtils::legacyFilterInput($_POST['GroupTitle']) : "";
        $periodName  = isset($_POST['PeriodName']) ? InputUtils::legacyFilterInput($_POST['PeriodName']) : "";
        $paramCode   = isset($_POST['ParamCode']) ? InputUtils::legacyFilterInput($_POST['ParamCode']) : "";
        $paramName   = isset($_POST['ParamName']) ? InputUtils::legacyFilterInput($_POST['ParamName']) : "";
    }

    // 1. Mengambil Opsi List dari person_custom_master [cite: 12, 13]
    if (!empty($targetField)) {
        $sSQL = "SELECT custom_Special FROM person_custom_master WHERE custom_Field = '" . $targetField . "'";
        $rsMaster = RunQuery($sSQL);
        
        if ($rsMaster && mysqli_num_rows($rsMaster) > 0) {
            $masterRow = mysqli_fetch_array($rsMaster, MYSQLI_ASSOC);
            $listID = $masterRow['custom_Special'];

            // Ambil label dari list_lst
            $sSQL = "SELECT lst_OptionID, lst_OptionName FROM list_lst WHERE lst_ID = " . (int)$listID . " ORDER BY lst_OptionSequence";
            $rsOptions = RunQuery($sSQL);
            while ($opt = mysqli_fetch_array($rsOptions, MYSQLI_ASSOC)) {
                $options[] = $opt;
            }
        }
    }

    // 2. Logika Hitung (Preview) dan Simpan (Submit)
    if (isset($_POST['Action']) && isset($_POST['SelectedOptions'])) {
        $selectedIDs = $_POST['SelectedOptions'];
        $commaIDs = implode(',', array_map('intval', $selectedIDs));
        
        // Query perhitungan count jemaat
        $sSQL = "SELECT COUNT(*) as total FROM person_custom WHERE " . $targetField . " IN (" . $commaIDs . ")";
        $rsCount = RunQuery($sSQL);
        $countRow = mysqli_fetch_array($rsCount, MYSQLI_ASSOC);
        $finalCount = (int)$countRow['total'];
        $showPreview = true;

        if ($_POST['Action'] === 'Submit') {
            $sSQL = "INSERT INTO recap_snapshots (recap_group_title, period_name, parameter_code, parameter_name, total_value) 
                    VALUES ('" . $groupTitle . "', '" . $periodName . "', '" . $paramCode . "', '" . $paramName . "', " . $finalCount . ")";
            RunQuery($sSQL);
            echo "<div class='alert alert-success'><i class='fa fa-check'></i> Data berhasil disimpan ke snapshot!</div>";
            $showPreview = false;
        }
    }
    ?>

    <div class="row">
        <div class="col-md-12">
            <form method="post" action="RecapBuilder.php" id="recapForm">
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">1. Metadata Laporan</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <label>Judul Rekap:</label>
                                <input type="text" name="GroupTitle" class="form-control" value="<?= htmlentities($groupTitle) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label>Periode:</label>
                                <input type="text" name="PeriodName" class="form-control" value="<?= htmlentities($periodName) ?>" placeholder="Contoh: Jan 2026" required>
                            </div>
                            <div class="col-md-4">
                                <label>Sumber Kolom:</label>
                                <select name="TargetField" class="form-control" onchange="document.getElementById('recapForm').submit();">
                                    <option value="">-- Pilih Kolom --</option>
                                    <?php
                                    $sSQL = "SELECT custom_Field, custom_Name FROM person_custom_master WHERE type_ID = 12";
                                    $rsFields = RunQuery($sSQL);
                                    while ($fRow = mysqli_fetch_array($rsFields, MYSQLI_ASSOC)) {
                                        $selected = ($targetField == $fRow['custom_Field']) ? "selected" : "";
                                        echo "<option value='" . $fRow['custom_Field'] . "' " . $selected . ">" . $fRow['custom_Name'] . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($targetField) && !empty($options)): ?>
                <div class="card card-warning">
                    <div class="card-header"><h3 class="card-title">2. Detail Parameter</h3></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <label>Pilih Parameter yang ingin dijumlahkan:</label>
                                <div style="border:1px solid #ccc; padding:10px; max-height:200px; overflow-y:auto; background:#f9f9f9;">
                                    <?php foreach ($options as $opt): ?>
                                        <div class="checkbox">
                                            <label>
                                                <input type="checkbox" name="SelectedOptions[]" value="<?= $opt['lst_OptionID'] ?>" 
                                                <?= (isset($_POST['SelectedOptions']) && in_array($opt['lst_OptionID'], $_POST['SelectedOptions'])) ? 'checked' : '' ?>>
                                                <?= $opt['lst_OptionName'] ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label>Code (Singkat):</label>
                                <input type="text" name="ParamCode" class="form-control" value="<?= htmlentities($paramCode) ?>" placeholder="Misal: AKK_WJR" required>
                            </div>
                            <div class="col-md-3">
                                <label>Name (Label Display):</label>
                                <input type="text" name="ParamName" class="form-control" value="<?= htmlentities($paramName) ?>" required>
                                <br>
                                <button type="submit" name="Action" value="Preview" class="btn btn-warning btn-block">Preview Angka</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($showPreview): ?>
                <div class="card card-success text-center">
                    <div class="card-body">
                        <h4>Hasil Perhitungan: <span style="font-size:32px; color:green;"><?= $finalCount ?></span></h4>
                        <p>Parameter akan disimpan dengan nama <b><?= htmlentities($paramName) ?></b></p>
                        <button type="submit" name="Action" value="Submit" class="btn btn-primary btn-lg">Konfirmasi & Simpan ke Snapshot</button>
                    </div>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php require_once 'Include/Footer.php'; ?>