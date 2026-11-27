<?php
$code = file_get_contents(__DIR__ . '/process_register.php');
echo "process_register.php uses getenv: " . (strpos($code, 'getenv') !== false ? 'YES' : 'NO (old code deployed)') . "<br>";
echo "Hardcoded old server still present: " . (strpos($code, 'mycardiffmet.database') !== false ? 'YES' : 'no') . "<br>";
echo "Server: " . getenv('DB_SERVER') . "<br>";

$conn = sqlsrv_connect(getenv('DB_SERVER'), array(
    "Database" => getenv('DB_NAME'),
    "Uid" => getenv('DB_USER'),
    "PWD" => getenv('DB_PASS'),
    "Encrypt" => 1,
    "TrustServerCertificate" => 0
));
if ($conn) {
    echo "CONNECTED<br>";
} else {
    foreach (sqlsrv_errors() as $e) { echo htmlspecialchars($e['message']) . "<br>"; }
}
