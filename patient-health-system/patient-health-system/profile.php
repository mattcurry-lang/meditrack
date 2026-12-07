<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$patient = current_patient();
$pid = (int) $patient['id'];

$profileErrors = array();
$passwordErrors = array();
$old = array(
    'full_name'   => $patient['full_name'],
    'email'       => $patient['email'],
    'phone'       => $patient['phone'],
    'dob'         => $patient['dob'],
    'gender'      => $patient['gender'],
    'blood_group' => (string) $patient['blood_group'],
    'allergies'   => (string) $patient['allergies'],
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? (string) $_POST['action'] : '';

    if ($action === 'profile') {
        foreach ($old as $key => $unused) {
            $old[$key] = trim((string) (isset($_POST[$key]) ? $_POST[$key] : ''));
        }
        $old['email'] = strtolower($old['email']);

        if (!csrf_valid()) {
            $profileErrors[] = 'Invalid form submission. Please try again.';
        }
        if ($old['full_name'] === '' || strlen($old['full_name']) > 100) {
            $profileErrors[] = 'Full name is required (max 100 characters).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
            $profileErrors[] = 'Please enter a valid email address.';
        }
        if (!preg_match('/^[0-9+\s-]{7,20}$/', $old['phone'])) {
            $profileErrors[] = 'Phone number must be 7-20 characters (digits, spaces, + or -).';
        }
        if (!valid_date($old['dob']) || $old['dob'] > date('Y-m-d') || $old['dob'] < '1900-01-01') {
            $profileErrors[] = 'Please enter a valid date of birth.';
        }
        if (!in_array($old['gender'], $GENDERS, true)) {
            $profileErrors[] = 'Please select your gender.';
        }
        if ($old['blood_group'] !== '' && !in_array($old['blood_group'], $BLOOD_GROUPS, true)) {
            $profileErrors[] = 'Invalid blood group selected.';
        }

        if (empty($profileErrors)) {
            $check = db()->prepare('SELECT id FROM patients WHERE email = :email AND id <> :id');
            $check->execute(array(':email' => $old['email'], ':id' => $pid));
            if ($check->fetch()) {
                $profileErrors[] = 'That email is already used by another account.';
            }
        }

        if (empty($profileErrors)) {
            try {
                $stmt = db()->prepare(
                    'UPDATE patients SET full_name = :full_name, email = :email, phone = :phone, dob = :dob,
                     gender = :gender, blood_group = :blood_group, allergies = :allergies WHERE id = :id'
                );
                $stmt->execute(array(
                    ':full_name'   => $old['full_name'],
                    ':email'       => $old['email'],
                    ':phone'       => $old['phone'],
                    ':dob'         => $old['dob'],
                    ':gender'      => $old['gender'],
                    ':blood_group' => $old['blood_group'] !== '' ? $old['blood_group'] : null,
                    ':allergies'   => $old['allergies'] !== '' ? $old['allergies'] : null,
                    ':id'          => $pid,
                ));
                $_SESSION['patient_name'] = $old['full_name'];
                set_flash('success', 'Profile updated successfully.');
                redirect('profile.php');
            } catch (PDOException $ex) {
                $profileErrors[] = 'Could not update your profile. Please try again.';
            }
        }
    } elseif ($action === 'password') {
        $current = (string) (isset($_POST['current_password']) ? $_POST['current_password'] : '');
        $new     = (string) (isset($_POST['new_password']) ? $_POST['new_password'] : '');
        $confirm = (string) (isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '');

        if (!csrf_valid()) {
            $passwordErrors[] = 'Invalid form submission. Please try again.';
        } else {
            $stmt = db()->prepare('SELECT password_hash FROM patients WHERE id = :id');
            $stmt->execute(array(':id' => $pid));
            $row = $stmt->fetch();
            if (!$row || !password_verify($current, $row['password_hash'])) {
                $passwordErrors[] = 'Your current password is incorrect.';
            }
            if (!valid_password($new)) {
                $passwordErrors[] = 'New password must be at least 8 characters and contain both letters and numbers.';
            }
            if ($new !== $confirm) {
                $passwordErrors[] = 'New passwords do not match.';
            }
        }

        if (empty($passwordErrors)) {
            $stmt = db()->prepare('UPDATE patients SET password_hash = :h WHERE id = :id');
            $stmt->execute(array(':h' => password_hash($new, PASSWORD_DEFAULT), ':id' => $pid));
            session_regenerate_id(true);
            set_flash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'My Profile';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>My Profile</h2>
        <p class="muted">Member since <?= e(date('F Y', strtotime($patient['created_at']))) ?></p>
    </div>
</div>

<div class="form-card wide">
    <h3>Personal information</h3>
    <?php show_errors($profileErrors); ?>
    <form method="post" action="profile.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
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
            <textarea id="allergies" name="allergies" rows="2"><?= e($old['allergies']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Save profile</button>
    </form>
</div>

<div class="form-card wide">
    <h3>Change password</h3>
    <?php show_errors($passwordErrors); ?>
    <form method="post" action="profile.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="form-group">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label for="new_password">New password</label>
                <input type="password" id="new_password" name="new_password" autocomplete="new-password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm new password</label>
                <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Change password</button>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
