<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$pid = (int) $_SESSION['patient_id'];
$id = (int) (isset($_GET['id']) ? $_GET['id'] : (isset($_POST['id']) ? $_POST['id'] : 0));

$fields = array('visit_date', 'doctor_name', 'symptoms', 'diagnosis', 'treatment', 'medication', 'blood_pressure', 'weight_kg', 'temperature_c', 'notes');
$data = array_fill_keys($fields, '');
$data['visit_date'] = date('Y-m-d');
$errors = array();

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM health_records WHERE id = :id AND patient_id = :pid');
    $stmt->execute(array(':id' => $id, ':pid' => $pid));
    $row = $stmt->fetch();
    if (!$row) {
        set_flash('error', 'Record not found.');
        redirect('records.php');
    }
    foreach ($fields as $f) {
        $data[$f] = (string) ($row[$f] !== null ? $row[$f] : '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $f) {
        $data[$f] = trim((string) (isset($_POST[$f]) ? $_POST[$f] : ''));
    }

    if (!csrf_valid()) {
        $errors[] = 'Invalid form submission. Please try again.';
    }
    if (!valid_date($data['visit_date']) || $data['visit_date'] > date('Y-m-d') || $data['visit_date'] < '1900-01-01') {
        $errors[] = 'Please enter a valid visit date (not in the future).';
    }
    if ($data['doctor_name'] === '' || strlen($data['doctor_name']) > 100) {
        $errors[] = 'Doctor / facility name is required (max 100 characters).';
    }
    if ($data['symptoms'] === '') {
        $errors[] = 'Symptoms are required.';
    }
    if ($data['diagnosis'] === '' || strlen($data['diagnosis']) > 255) {
        $errors[] = 'Diagnosis is required (max 255 characters).';
    }
    if ($data['blood_pressure'] !== '' && !preg_match('/^\d{2,3}\/\d{2,3}$/', $data['blood_pressure'])) {
        $errors[] = 'Blood pressure must look like 120/80.';
    }
    if ($data['weight_kg'] !== '' && (!is_numeric($data['weight_kg']) || $data['weight_kg'] < 1 || $data['weight_kg'] > 500)) {
        $errors[] = 'Weight must be a number between 1 and 500 kg.';
    }
    if ($data['temperature_c'] !== '' && (!is_numeric($data['temperature_c']) || $data['temperature_c'] < 25 || $data['temperature_c'] > 45)) {
        $errors[] = 'Temperature must be a number between 25 and 45 °C.';
    }

    if (empty($errors)) {
        $common = array(
            ':visit_date'     => $data['visit_date'],
            ':doctor_name'    => $data['doctor_name'],
            ':symptoms'       => $data['symptoms'],
            ':diagnosis'      => $data['diagnosis'],
            ':treatment'      => $data['treatment'] !== '' ? $data['treatment'] : null,
            ':medication'     => $data['medication'] !== '' ? $data['medication'] : null,
            ':blood_pressure' => $data['blood_pressure'] !== '' ? $data['blood_pressure'] : null,
            ':weight_kg'      => $data['weight_kg'] !== '' ? $data['weight_kg'] : null,
            ':temperature_c'  => $data['temperature_c'] !== '' ? $data['temperature_c'] : null,
            ':notes'          => $data['notes'] !== '' ? $data['notes'] : null,
        );
        try {
            if ($id > 0) {
                $stmt = db()->prepare(
                    'UPDATE health_records SET visit_date = :visit_date, doctor_name = :doctor_name, symptoms = :symptoms,
                     diagnosis = :diagnosis, treatment = :treatment, medication = :medication, blood_pressure = :blood_pressure,
                     weight_kg = :weight_kg, temperature_c = :temperature_c, notes = :notes
                     WHERE id = :id AND patient_id = :pid'
                );
                $stmt->execute($common + array(':id' => $id, ':pid' => $pid));
                set_flash('success', 'Record updated successfully.');
                redirect('record_view.php?id=' . $id);
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO health_records (patient_id, visit_date, doctor_name, symptoms, diagnosis, treatment, medication, blood_pressure, weight_kg, temperature_c, notes)
                     VALUES (:pid, :visit_date, :doctor_name, :symptoms, :diagnosis, :treatment, :medication, :blood_pressure, :weight_kg, :temperature_c, :notes)'
                );
                $stmt->execute($common + array(':pid' => $pid));
                set_flash('success', 'Record added successfully.');
                redirect('records.php');
            }
        } catch (PDOException $ex) {
            $errors[] = 'Could not save the record. Please try again.';
        }
    }
}

$pageTitle = $id > 0 ? 'Edit Record' : 'Add Record';
include __DIR__ . '/includes/header.php';
?>
<div class="form-card wide">
    <h2><?= $id > 0 ? 'Edit Health Record' : 'Add Health Record' ?></h2>
    <?php show_errors($errors); ?>
    <form method="post" action="record_form.php<?= $id > 0 ? '?id=' . $id : '' ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="grid-2">
            <div class="form-group">
                <label for="visit_date">Visit date *</label>
                <input type="date" id="visit_date" name="visit_date" max="<?= date('Y-m-d') ?>" value="<?= e($data['visit_date']) ?>" required>
            </div>
            <div class="form-group">
                <label for="doctor_name">Doctor / facility *</label>
                <input type="text" id="doctor_name" name="doctor_name" maxlength="100" value="<?= e($data['doctor_name']) ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label for="symptoms">Symptoms *</label>
            <textarea id="symptoms" name="symptoms" rows="3" required><?= e($data['symptoms']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="diagnosis">Diagnosis *</label>
            <input type="text" id="diagnosis" name="diagnosis" maxlength="255" value="<?= e($data['diagnosis']) ?>" required>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label for="treatment">Treatment</label>
                <textarea id="treatment" name="treatment" rows="3"><?= e($data['treatment']) ?></textarea>
            </div>
            <div class="form-group">
                <label for="medication">Medication prescribed</label>
                <textarea id="medication" name="medication" rows="3" placeholder="Name, dose, duration"><?= e($data['medication']) ?></textarea>
            </div>
        </div>
        <div class="grid-3">
            <div class="form-group">
                <label for="blood_pressure">Blood pressure (mmHg)</label>
                <input type="text" id="blood_pressure" name="blood_pressure" maxlength="7" placeholder="120/80" value="<?= e($data['blood_pressure']) ?>">
            </div>
            <div class="form-group">
                <label for="weight_kg">Weight (kg)</label>
                <input type="number" id="weight_kg" name="weight_kg" step="0.01" min="1" max="500" value="<?= e($data['weight_kg']) ?>">
            </div>
            <div class="form-group">
                <label for="temperature_c">Temperature (°C)</label>
                <input type="number" id="temperature_c" name="temperature_c" step="0.1" min="25" max="45" value="<?= e($data['temperature_c']) ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="notes">Additional notes</label>
            <textarea id="notes" name="notes" rows="3"><?= e($data['notes']) ?></textarea>
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary"><?= $id > 0 ? 'Save changes' : 'Add record' ?></button>
            <a class="btn btn-outline" href="records.php">Cancel</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
