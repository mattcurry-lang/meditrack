<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$patient = current_patient();
$pid = (int) $patient['id'];

$stmt = db()->prepare('SELECT COUNT(*) AS total, MAX(visit_date) AS last_visit FROM health_records WHERE patient_id = :pid');
$stmt->execute(array(':pid' => $pid));
$stats = $stmt->fetch();

$stmt = db()->prepare('SELECT id, visit_date, doctor_name, diagnosis FROM health_records WHERE patient_id = :pid ORDER BY visit_date DESC, id DESC LIMIT 5');
$stmt->execute(array(':pid' => $pid));
$recent = $stmt->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Hello, <?= e($patient['full_name']) ?></h2>
        <p class="muted">Here is a summary of your health information.</p>
    </div>
    <a class="btn btn-primary" href="record_form.php">+ Add record</a>
</div>

<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $stats['total'] ?></span><span class="stat-label">Total records</span></div>
    <div class="stat"><span class="stat-num"><?= $stats['last_visit'] ? e(date('d M Y', strtotime($stats['last_visit']))) : '-' ?></span><span class="stat-label">Last visit</span></div>
    <div class="stat"><span class="stat-num"><?= e($patient['blood_group'] ? $patient['blood_group'] : '-') ?></span><span class="stat-label">Blood group</span></div>
    <div class="stat"><span class="stat-num"><?= (int) calc_age($patient['dob']) ?></span><span class="stat-label">Age (years)</span></div>
</div>

<div class="card">
    <h3>Allergies</h3>
    <p><?= $patient['allergies'] ? nl2br(e($patient['allergies'])) : '<span class="muted">None recorded.</span>' ?></p>
</div>

<div class="card">
    <div class="page-head tight">
        <h3>Recent records</h3>
        <a href="records.php">View all</a>
    </div>
    <?php if (empty($recent)): ?>
        <p class="muted">No records yet. <a href="record_form.php">Add your first record</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><?= e(date('d M Y', strtotime($r['visit_date']))) ?></td>
                    <td><?= e($r['doctor_name']) ?></td>
                    <td><?= e($r['diagnosis']) ?></td>
                    <td class="actions"><a href="record_view.php?id=<?= (int) $r['id'] ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
