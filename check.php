$pw = getenv('DB_PASS');
echo "Password has leading/trailing whitespace: " . ($pw !== trim($pw) ? 'YES' : 'no') . "<br>";
echo "Password special characters: " . preg_match_all('/[^A-Za-z0-9]/', $pw) . "<br>";

$c2 = sqlsrv_connect(getenv('DB_SERVER'), array(
    "Database" => "master",
    "Uid" => getenv('DB_USER'),
    "PWD" => $pw,
    "Encrypt" => 1,
    "TrustServerCertificate" => 0
));
echo $c2 ? "Login to master: OK<br>" : "Login to master: FAILED<br>";
