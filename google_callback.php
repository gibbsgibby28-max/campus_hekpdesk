<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/google.php';

function google_fail(string $message): never
{
    flash('error', $message);
    redirect(url('login'));
}

if (!google_enabled()) {
    google_fail('Google sign-in is not configured.');
}
$expected = (string) ($_SESSION['google_state'] ?? '');
unset($_SESSION['google_state']);
$state = (string) ($_GET['state'] ?? '');
$code = (string) ($_GET['code'] ?? '');
if ($expected === '' || !hash_equals($expected, $state) || $code === '') {
    google_fail('Google sign-in was cancelled or could not be verified. Please try again.');
}

$token = google_http('https://oauth2.googleapis.com/token', [
    'code' => $code,
    'client_id' => getenv('GOOGLE_CLIENT_ID'),
    'client_secret' => getenv('GOOGLE_CLIENT_SECRET'),
    'redirect_uri' => google_redirect_uri(),
    'grant_type' => 'authorization_code',
]);
$profile = $token && !empty($token['access_token'])
    ? google_http('https://openidconnect.googleapis.com/v1/userinfo', null, (string) $token['access_token'])
    : null;
$email = strtolower(trim((string) ($profile['email'] ?? '')));
if (!$profile || $email === '' || empty($profile['email_verified'])) {
    google_fail('Google did not return a verified email address.');
}

$stmt = db()->prepare('SELECT id, is_active FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$account = $stmt->fetch();
if (!$account) {
    $name = trim((string) ($profile['name'] ?? '')) ?: explode('@', $email)[0];
    db()->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)')
        ->execute([mb_substr($name, 0, 150), $email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), 'student']);
    $account = ['id' => (int) db()->lastInsertId(), 'is_active' => 1];
    audit('Student account registered', 'Google sign-in', (int) $account['id']);
}
if (!(int) $account['is_active']) {
    google_fail('This account is inactive. Contact a system administrator.');
}

session_regenerate_id(true);
$_SESSION['user'] = ['id' => (int) $account['id']];
$_SESSION['last_activity'] = time();
audit('User signed in with Google', null, (int) $account['id']);
redirect(url('dashboard'));
