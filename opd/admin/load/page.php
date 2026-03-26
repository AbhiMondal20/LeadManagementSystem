<?php
require 'jwt_helper.php';

try {
    $token = JwtHelper::generate([
        "study_uid" => "1.2.3.4.5"
    ]);

    echo "<pre>";
    echo "JWT Generated:\n\n";
    echo $token;
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
