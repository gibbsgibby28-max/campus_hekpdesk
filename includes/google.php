<?php
declare(strict_types=1);

function google_enabled(): bool
{
    return (getenv('GOOGLE_CLIENT_ID') ?: '') !== '' && (getenv('GOOGLE_CLIENT_SECRET') ?: '') !== '';
}

function google_redirect_uri(): string
{
    $configured = getenv('GOOGLE_REDIRECT_URI') ?: '';
    if ($configured !== '') {
        return $configured;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $dir . '/google_callback.php';
}

function google_http(string $url, ?array $post = null, ?string $bearer = null): ?array
{
    $ch = curl_init($url);
    $headers = $bearer ? ['Authorization: Bearer ' . $bearer] : [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $status !== 200) {
        return null;
    }
    $data = json_decode((string) $body, true);
    return is_array($data) ? $data : null;
}
