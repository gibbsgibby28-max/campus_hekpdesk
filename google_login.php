<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/google.php';

if (!google_enabled()) {
    flash('error', 'Google sign-in is not configured.');
    redirect(url('login'));
}
$state = bin2hex(random_bytes(16));
$_SESSION['google_state'] = $state;
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => getenv('GOOGLE_CLIENT_ID'),
    'redirect_uri' => google_redirect_uri(),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'prompt' => 'select_account',
]));
exit;
