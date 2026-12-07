<?php
require_once __DIR__ . '/includes/functions.php';
require_guest();

define('MAX_ATTEMPTS', 5);
define('LOCKOUT_SECONDS', 300);

$errors = array();
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) (isset($_POST['email']) ? $_POST['email'] : '')));
    $password = (string) (isset($_POST['password']) ? $_POST['password'] : '');

    if (!csrf_valid()) {
        $errors[] = 'Invalid form submission. Please try again.';
    } elseif (!empty($_SESSION['lockout_until']) && $_SESSION['lockout_until'] > time()) {
        $minutes = (int) ceil(($_SESSION['lockout_until'] - time()) / 60);
        $errors[] = 'Too many failed attempts. Try again in about ' . $minutes . ' minute(s).';
    } elseif ($email === '' || $password === '') {
        $errors[] = 'Please enter your email and password.';
    } else {
        $stmt = db()->prepare('SELECT id, full_name, password_hash FROM patients WHERE email = :email');
        $stmt->execute(array(':email' => $email));
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            unset($_SESSION['login_attempts'], $_SESSION['lockout_until']);
            $_SESSION['patient_id'] = (int) $user['id'];
            $_SESSION['patient_name'] = $user['full_name'];
            $_SESSION['last_activity'] = time();
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $up = db()->prepare('UPDATE patients SET password_hash = :h WHERE id = :id');
                $up->execute(array(':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int) $user['id']));
            }
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('dashboard.php');
        }

        $_SESSION['login_attempts'] = (isset($_SESSION['login_attempts']) ? $_SESSION['login_attempts'] : 0) + 1;
        if ($_SESSION['login_attempts'] >= MAX_ATTEMPTS) {
            $_SESSION['lockout_until'] = time() + LOCKOUT_SECONDS;
            $_SESSION['login_attempts'] = 0;
        }
        $errors[] = 'Incorrect email or password.';
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>
<div class="form-card">
    <h2>Patient Login</h2>
    <p class="muted">Log in to view and manage your health records.</p>
    <?php show_errors($errors); ?>
    <form method="post" action="login.php" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Log in</button>
    </form>
    <p class="center">New here? <a href="register.php">Create an account</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
