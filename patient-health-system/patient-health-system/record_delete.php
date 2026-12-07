<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    set_flash('error', 'Invalid request.');
    redirect('records.php');
}

$id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
$stmt = db()->prepare('DELETE FROM health_records WHERE id = :id AND patient_id = :pid');
$stmt->execute(array(':id' => $id, ':pid' => (int) $_SESSION['patient_id']));

if ($stmt->rowCount() > 0) {
    set_flash('success', 'Record deleted.');
} else {
    set_flash('error', 'Record not found.');
}
redirect('records.php');
