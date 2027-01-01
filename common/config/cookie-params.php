<?php

/**
 * Shared flags for login, session and CSRF cookies (frontend and backend).
 *
 * "secure" follows the current request, so the site still works on plain HTTP
 * locally. A forged X-Forwarded-Proto only affects the sender's own cookies.
 */
$https = in_array(strtolower((string)($_SERVER['HTTPS'] ?? '')), ['on', '1'], true)
    || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

return [
    'httpOnly' => true,
    'secure'   => $https,
    'sameSite' => 'Lax',
];
