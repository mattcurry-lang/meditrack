<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    redirect('dashboard.php');
}
$pageTitle = 'Welcome';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <h1>Your health records, all in one place</h1>
    <p>MediTrack lets you securely store visits, diagnoses, treatments and medication so you always have your medical history at hand.</p>
    <div class="hero-actions">
        <a class="btn btn-primary" href="register.php">Create an account</a>
        <a class="btn btn-outline" href="login.php">Log in</a>
    </div>
</section>
<section class="features">
    <div class="card"><h3>Secure access</h3><p>Passwords are hashed and every record is visible only to its owner.</p></div>
    <div class="card"><h3>Full history</h3><p>Record symptoms, diagnosis, treatment, medication and vital signs for every visit.</p></div>
    <div class="card"><h3>Easy to manage</h3><p>Search, update, print or delete your records at any time.</p></div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
