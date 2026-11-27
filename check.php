<?php
foreach (['DB_SERVER','DB_NAME','DB_USER','DB_PASS'] as $k) {
    $v = getenv($k);
    echo $k . ': ' . ($v === false ? 'NOT SET' : strlen($v) . ' chars') . "<br>";
}
