<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$pid = (int) $_SESSION['patient_id'];
$id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);

$stmt = db()->prepare('SELECT * FROM health_records WHERE id = :id AND patient_id = :pid');
$stmt->execute(array(':id' => $id, ':pid' => $pid));
$r = $stmt->fetch();
if (!$r) {
    set_flash('error', 'Record not found.');
    redirect('records.php');
}

function show_field($label, $value, $unit = '')
{
    echo '<div class="detail"><span class="detail-label">' . e($label) . '</span><span class="detail-value">';
    if ($value === null || $value === '') {
        echo '<span class="muted">Not provided</span>';
    } else {
        echo nl2br(e($value)) . ($unit !== '' ? ' ' . e($unit) : '');
    }
    echo '</span></div>';
}

$pageTitle = 'Record Details';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head no-print">
    <h2>Record Details</h2>
    <div class="btn-row">
        <button type="button" class="btn btn-outline" onclick="window.print()">Print</button>
        <a class="btn btn-primary" href="record_form.php?id=<?= (int) $r['id'] ?>">Edit</a>
        <a class="btn btn-outline" href="records.php">Back</a>
    </div>
</div>
<div class="card">
    <h3><?= e($r['diagnosis']) ?></h3>
    <p class="muted">Visit on <?= e(date('d F Y', strtotime($r['visit_date']))) ?> &middot; <?= e($r['doctor_name']) ?></p>
    <hr>
    <?php
    show_field('Symptoms', $r['symptoms']);
    show_field('Treatment', $r['treatment']);
    show_field('Medication', $r['medication']);
    show_field('Blood pressure', $r['blood_pressure'], 'mmHg');
    show_field('Weight', $r['weight_kg'] !== null ? rtrim(rtrim($r['weight_kg'], '0'), '.') : null, 'kg');
    show_field('Temperature', $r['temperature_c'], '°C');
    show_field('Notes', $r['notes']);
    ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
