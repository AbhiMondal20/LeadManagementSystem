<?php
date_default_timezone_set('Asia/Kolkata');

$serverName = "localhost";
$username = "u543350320_LeadDBA";
$password = "jGfuJD!;1@";
$database = "u543350320_LeadDBA";

// Create connection
$conn = mysqli_connect($serverName, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
} else {
    // echo "Connected successfully";
}


// this is Leads CRM database
$db3_server = "localhost";
$db3_user   = "u543350320_lead_Leadcrm";
$db3_pass   = "jZ!R4bjfj@F3";
$db3_name   = "u543350320_lead_Leadcrm";

$cmrleads = mysqli_connect($db3_server, $db3_user, $db3_pass, $db3_name);
if (!$cmrleads) {
    die("DB3 Connection failed: " . mysqli_connect_error());
}


// this is Renewals database
$db5_server = "localhost";
$db5_user   = "u543350320_leadrenewals";
$db5_pass   = "Ip!C6!;h9";
$db5_name   = "u543350320_leadrenewals";

$renewals = mysqli_connect($db5_server, $db5_user, $db5_pass, $db5_name);
if (!$renewals) {
    die("DB5 Connection failed: " . mysqli_connect_error());
}



?>
