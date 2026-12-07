<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$pid = (int) $_SESSION['patient_id'];
$q = trim((string) (isset($_GET['q']) ? $_GET['q'] : ''));

if ($q !== '') {
    $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $q) . '%';
    $stmt = db()->prepare(
        'SELECT id, visit_date, doctor_name, diagnosis, medication FROM health_records
         WHERE patient_id = :pid AND (diagnosis LIKE :q1 OR doctor_name LIKE :q2 OR symptoms LIKE :q3 OR medication LIKE :q4)
         ORDER BY visit_date DESC, id DESC'
    );
    $stmt->execute(array(':pid' => $pid, ':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like));
} else {
    $stmt = db()->prepare('SELECT id, visit_date, doctor_name, diagnosis, medication FROM health_records WHERE patient_id = :pid ORDER BY visit_date DESC, id DESC');
    $stmt->execute(array(':pid' => $pid));
}
$records = $stmt->fetchAll();

$pageTitle = 'My Records';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>My Health Records</h2>
        <p class="muted"><?= count($records) ?> record(s) <?= $q !== '' ? 'matching your search' : 'found' ?>.</p>
    </div>
    <a class="btn btn-primary" href="record_form.php">+ Add record</a>
</div>

<form method="get" action="records.php" class="search-form">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search diagnosis, doctor, symptoms or medication">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-outline" href="records.php">Clear</a><?php endif; ?>
</form>

<div class="card">
<?php if (empty($records)): ?>
    <p class="muted">No records to show.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th>Medication</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($records as $r): ?>
            <tr>
                <td><?= e(date('d M Y', strtotime($r['visit_date']))) ?></td>
                <td><?= e($r['doctor_name']) ?></td>
                <td><?= e($r['diagnosis']) ?></td>
                <td><?= $r['medication'] ? e($r['medication']) : '<span class="muted">-</span>' ?></td>
                <td class="actions">
                    <a href="record_view.php?id=<?= (int) $r['id'] ?>">View</a>
                    <a href="record_form.php?id=<?= (int) $r['id'] ?>">Edit</a>
                    <form method="post" action="record_delete.php" class="inline-form" onsubmit="return confirm('Delete this record permanently?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" class="link-btn danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
