<?php
require_once __DIR__ . '/includes/functions.php';
require_guest();

$errors = array();
$old = array(
    'full_name' => '', 'email' => '', 'phone' => '', 'dob' => '',
    'gender' => '', 'blood_group' => '', 'allergies' => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $unused) {
        $old[$key] = trim((string) (isset($_POST[$key]) ? $_POST[$key] : ''));
    }
    $old['email'] = strtolower($old['email']);
    $password = (string) (isset($_POST['password']) ? $_POST['password'] : '');
    $confirm  = (string) (isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '');

    if (!csrf_valid()) {
        $errors[] = 'Invalid form submission. Please try again.';
    }
    if ($old['full_name'] === '' || strlen($old['full_name']) > 100) {
        $errors[] = 'Full name is required (max 100 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\s-]{7,20}$/', $old['phone'])) {
        $errors[] = 'Phone number must be 7-20 characters (digits, spaces, + or -).';
    }
    if (!valid_date($old['dob']) || $old['dob'] > date('Y-m-d') || $old['dob'] < '1900-01-01') {
        $errors[] = 'Please enter a valid date of birth.';
    }
    if (!in_array($old['gender'], $GENDERS, true)) {
        $errors[] = 'Please select your gender.';
    }
    if ($old['blood_group'] !== '' && !in_array($old['blood_group'], $BLOOD_GROUPS, true)) {
        $errors[] = 'Invalid blood group selected.';
    }
    if (!valid_password($password)) {
        $errors[] = 'Password must be at least 8 characters and contain both letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $check = db()->prepare('SELECT id FROM patients WHERE email = :email');
        $check->execute(array(':email' => $old['email']));
        if ($check->fetch()) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO patients (full_name, email, phone, dob, gender, blood_group, allergies, password_hash)
                 VALUES (:full_name, :email, :phone, :dob, :gender, :blood_group, :allergies, :password_hash)'
            );
            $stmt->execute(array(
                ':full_name'     => $old['full_name'],
                ':email'         => $old['email'],
                ':phone'         => $old['phone'],
                ':dob'           => $old['dob'],
                ':gender'        => $old['gender'],
                ':blood_group'   => $old['blood_group'] !== '' ? $old['blood_group'] : null,
                ':allergies'     => $old['allergies'] !== '' ? $old['allergies'] : null,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ));
            set_flash('success', 'Registration successful! You can now log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors[] = 'An account with that email already exists.';
            } else {
                $errors[] = 'Something went wrong while saving your account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>
<div class="form-card wide">
    <h2>Patient Registration</h2>
    <p class="muted">Create your account to start keeping your health records.</p>
    <?php show_errors($errors); ?>
    <form method="post" action="register.php" novalidate>
        <?= csrf_field() ?>
        <div class="grid-2">
            <div class="form-group">
                <label for="full_name">Full name *</label>
                <input type="text" id="full_name" name="full_name" maxlength="100" value="<?= e($old['full_name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" maxlength="150" value="<?= e($old['email']) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone *</label>
                <input type="tel" id="phone" name="phone" maxlength="20" value="<?= e($old['phone']) ?>" required>
            </div>
            <div class="form-group">
                <label for="dob">Date of birth *</label>
                <input type="date" id="dob" name="dob" max="<?= date('Y-m-d') ?>" value="<?= e($old['dob']) ?>" required>
            </div>
            <div class="form-group">
                <label for="gender">Gender *</label>
                <select id="gender" name="gender" required>
                    <option value="">-- Select --</option>
                    <?php foreach ($GENDERS as $g): ?>
                        <option value="<?= e($g) ?>" <?= $old['gender'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="blood_group">Blood group</label>
                <select id="blood_group" name="blood_group">
                    <option value="">-- Unknown --</option>
                    <?php foreach ($BLOOD_GROUPS as $bg): ?>
                        <option value="<?= e($bg) ?>" <?= $old['blood_group'] === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="allergies">Known allergies</label>
            <textarea id="allergies" name="allergies" rows="2" placeholder="e.g. Penicillin, peanuts (leave blank if none)"><?= e($old['allergies']) ?></textarea>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required>
                <small class="muted">At least 8 characters, with letters and numbers.</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm password *</label>
                <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Register</button>
    </form>
    <p class="center">Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
