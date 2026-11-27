<?php
require __DIR__ . '/includes/bootstrap.php';
$cid = getenv('OAUTH_CLIENT_ID');
$redirectUri = getenv('OAUTH_REDIRECT_URI');
if (!$cid || !$redirectUri) { flash('Microsoft sign-in is not configured.', 'error'); redirect('/login.php'); }
$tenant = getenv('OAUTH_TENANT') ?: 'common';
$_SESSION['oauth_state'] = bin2hex(random_bytes(16));
redirect("https://login.microsoftonline.com/$tenant/oauth2/v2.0/authorize?" . http_build_query([
    'client_id' => $cid, 'response_type' => 'code', 'redirect_uri' => $redirectUri,
    'response_mode' => 'query', 'scope' => 'openid profile email', 'state' => $_SESSION['oauth_state'],
]));
