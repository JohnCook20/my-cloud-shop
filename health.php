<?php
// Health probe for App Service health checks, the CI smoke test and load tests. Shows which instance answered.
define('NO_SESSION', true);
require __DIR__ . '/includes/bootstrap.php';
$ok = true;
try { db_one('SELECT 1 AS ok'); } catch (Throwable $t) { $ok = false; }
json_out(['status' => $ok ? 'ok' : 'degraded', 'database' => $ok ? 'up' : 'down',
    'instance' => substr((string)(getenv('WEBSITE_INSTANCE_ID') ?: gethostname()), 0, 8), 'time' => gmdate('c')], $ok ? 200 : 503);
