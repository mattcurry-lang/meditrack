<?php
require_once __DIR__ . '/../config.php';

define('SESSION_TIMEOUT', 1800); // 30 minutes of inactivity

$BLOOD_GROUPS = array('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-');
$GENDERS      = array('Male', 'Female', 'Other');

/* ---------- Output / navigation helpers ---------- */

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = array('type' => $type, 'msg' => $message);
}

function show_flash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}

function show_errors($errors)
{
    if (!empty($errors)) {
        echo '<div class="alert alert-error"><ul>';
        foreach ($errors as $err) {
            echo '<li>' . e($err) . '</li>';
        }
        echo '</ul></div>';
    }
}

/* ---------- CSRF protection ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid()
{
    return isset($_POST['csrf_token'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf_token']);
}

/* ---------- Authentication ---------- */

function is_logged_in()
{
    if (empty($_SESSION['patient_id'])) {
        return false;
    }
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        $_SESSION = array();
        session_regenerate_id(true);
        $_SESSION['flash'] = array('type' => 'error', 'msg' => 'Your session expired. Please log in again.');
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

function require_login()
{
    if (!is_logged_in()) {
        if (empty($_SESSION['flash'])) {
            set_flash('error', 'Please log in to continue.');
        }
        redirect('login.php');
    }
}

function require_guest()
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}

function current_patient()
{
    static $patient = null;
    if ($patient === null) {
        $stmt = db()->prepare('SELECT id, full_name, email, phone, dob, gender, blood_group, allergies, created_at FROM patients WHERE id = :id');
        $stmt->execute(array(':id' => (int) $_SESSION['patient_id']));
        $patient = $stmt->fetch();
        if (!$patient) {
            $_SESSION = array();
            session_regenerate_id(true);
            set_flash('error', 'Account not found. Please register again.');
            redirect('login.php');
        }
    }
    return $patient;
}

/* ---------- Validation helpers ---------- */

function valid_date($date)
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function valid_password($password)
{
    return strlen($password) >= 8
        && preg_match('/[A-Za-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

function calc_age($dob)
{
    $birth = new DateTime($dob);
    $today = new DateTime('today');
    return $birth->diff($today)->y;
}
