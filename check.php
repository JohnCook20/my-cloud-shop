<?php
$pw = getenv('DB_PASS');
echo "Password has leading/trailing whitespace: " . ($pw !== trim($pw) ? 'YES' : 'no') . "<br>";
echo "Password special characters: " . preg_match_all('/[^A-Za-z0-9]/', $pw) . "<br>";

$c1 = sqlsrv_connect(getenv('DB_SERVER'), array(
    "Database" => getenv('DB_NAME'),
    "Uid" => getenv('DB_USER'),
    "PWD" => $pw,
    "Encrypt" => 1,
    "TrustServerCertificate" => 0
));
echo $c1 ? "Login to myDatabase: OK<br>" : "Login to myDatabase: FAILED<br>";

$c2 = sqlsrv_connect(getenv('DB_SERVER'), array(
    "Database" => "master",
    "Uid" => getenv('DB_USER'),
    "PWD" => $pw,
    "Encrypt" => 1,
    "TrustServerCertificate" => 0
));
echo $c2 ? "Login to master: OK<br>" : "Login to master: FAILED<br>";
