<?php
$pass_raw = "diponegoro#122admin";
$data_md5 = md5($pass_raw);
$pass_sha = hash("sha512", $data_md5);

echo "Raw: " . $pass_raw . "\n";
echo "MD5: " . $data_md5 . "\n";
echo "SHA-512 of MD5: " . $pass_sha . "\n";

$db_hash = "edbd881f1ee2f76ba0bd70fd184f87711be991a0401fd07ccd4b199665f00761afc91731d8d8ba6cbb188b2ed5bfb465b9f3d30231eb0430b9f90fe91d136648";
if ($pass_sha === $db_hash) {
    echo "MATCHES DB HASH EXACTLY!\n";
} else {
    echo "DOES NOT MATCH DB HASH!\n";
    echo "Length of DB Hash: " . strlen($db_hash) . "\n";
    echo "Length of calculated Hash: " . strlen($pass_sha) . "\n";
}
?>
