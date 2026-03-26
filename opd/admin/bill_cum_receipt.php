<?php
session_start();
if (isset($_SESSION["login"]) && $_SESSION["login"] == true) {
    $login_username = $_SESSION["username"];
} else {
    echo "<script>location.href='../../login';</script>";
}
include "../../db_conn.php";
include "../../function.php";
require "../vendor/autoload.php";
$mpdf = new \Mpdf\Mpdf([
    "mode" => "utf-8",
    "format" => "A5-L",
    "allow_remote_images" => true,
    "debug" => true,
]);
$mpdf->SetHTMLHeader('<link rel="icon" href="images/icon-1.svg">');

$rno1 = isset($_GET["rno"]) ? $_GET["rno"] : "";
$billno1 = isset($_GET["billno"]) ? $_GET["billno"] : "";
if (!empty($rno1) && !empty($billno1)) {
    $sql1 =
        "SELECT bd.pname AS pname, bd.phone AS phone, rs.rdocname AS rdocname,bd.billdate AS billdate, bd.totalPrice AS totalPrice, bd.totalAdj AS totalAdj, bd.discount AS discount, bd.billAmount AS billAmount, bd.paidAmount AS paidAmount, bd.balance AS balance, bd.status AS status, rs.rage AS rage, rs.rsex AS rsex,rs.radd1 AS add1,rs.radd2 AS add2,rs.rcity AS city,rs.opid AS opid FROM billingdetails AS bd INNER JOIN registration AS rs ON bd.rno = rs.rno WHERE bd.rno = ? AND bd.billno = ?";
    $stmt1 = mysqli_prepare($conn, $sql1);
    mysqli_stmt_bind_param($stmt1, "ii", $rno1, $billno1);
    mysqli_stmt_execute($stmt1);
    $result1 = mysqli_stmt_get_result($stmt1);
    if (!$result1) {
        die(mysqli_error($conn));
    }
    if ($row = mysqli_fetch_assoc($result1)) {
        $pname = $row["pname"];
        $phone = $row["phone"];
        $billdate1 = $row["billdate"];
        $billdateObj = new DateTime($billdate1);
        $billdate = $billdateObj->format("d-M-Y h:i A");
        $totalPrice = $row["totalPrice"];
        $rdocname = $row["rdocname"];
        $totalAdj = $row["totalAdj"];
        $discount = $row["discount"];
        $billAmount = $row["billAmount"];
        $paidAmount = $row["paidAmount"];
        $balance = $row["balance"];
        $status = $row["status"];
        $gender = $row["rsex"];
        $age = $row["rage"];
        $add1 = $row["add1"];
        $add2 = $row["add2"];
        $city = $row["city"];
        $opid = $row["opid"];
        $paidAmount = (float) $paidAmount;
    } else {
        echo "No data found for the provided rno and billno.";
    }
    mysqli_stmt_close($stmt1);
}
$img = file_get_contents("https://erp.sriscan.in/opd/images/sriscan-later-head.png");
$base64 = base64_encode($img);

$header =
    '
</div>
    <div style="text-align: center; padding: 0; margin: 0;" >
    
        <img src="data:image/png;base64,'.$base64.'">

    </div>
<div class="container">
<div style="text-align: center;"><strong>Bill Cum Receipt</strong></div>
<span>----------------------------------------------------------------------------------------------------------------------------------------------------</span>
    <div class="wrapper">
        <div class="box a" style="font-size: 12px;"><strong>Name</strong> &nbsp;&nbsp;&nbsp;<span class="txt">:&nbsp;' .
    $pname .
    '</span></div>
        <div class="box b" id="age" style="font-size: 12px;"><strong>Age & Gender</strong>&nbsp;&nbsp;<span class="txt">:&nbsp;' .
    $age .
    " / " .
    $gender .
    '</span></div>
    </div>
    <div class="wrapper" style="font-size: 12px;">
        <div class="box a"><strong>Reg No</strong>&nbsp;<span class="txt">:&nbsp;' .
    $rno1 .
    '</span></div>
        <div class="box b" id="reg_date"><strong>Bill Date</strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;' .
    $billdate .
    '</div>
    </div>
    <div class="wrapper" style="font-size: 12px;">
        <div class="box a"><strong>Phone</strong>&nbsp;&nbsp;&nbsp;<span class="txt">:&nbsp;' .
    $phone .
    '</span></div>
    </div>
   <div class="wrapper" style="font-size: 12px;">
        <div class="box b" id="reg_date"><strong>Ref. Doctor</strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;' .
    $rdocname .
    '</div>
    </div>
    <div class="wrapper" style="font-size: 12px;">
        <div class="box a"><strong>Bill No</strong>&nbsp;&nbsp;<span class="txt">:&nbsp;' .
    $billno1 .
    '</span></div>
    </div>
    <div class="wrapper" style="font-size: 12px;">
        <div class="box b" id="reg_date"><strong>Address: </strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:&nbsp;' .
    $add1 .
    ",&nbsp;" .
    $city .
    '</div>
    </div>
    
    <span>----------------------------------------------------------------------------------------------------------------------------------------------------</span>
</div><br><br><br>';
$html2 = '<table id="myTable" style="margin: 0 auto; padding: 0px;">
    <thead>
        <tr>
            <th style="padding: 0; font-size: 12px;">Sr. No.</th>
            <th style="padding: 0 60px; font-size: 12px;">Description</th>
            <th style="padding: 0 10px; font-size: 12px;">Qty</th>
            <th style="padding: 0 10px; font-size: 12px;">Amount</th>
        </tr>
    </thead>
    <tbody><span>----------------------------------------------------------------------------------------------------------------------------------------------------</span>';
$sql =
    "SELECT b.servname, b.uname, b.servrate\n    FROM billing AS b \n    WHERE b.rno = ? AND b.billno = ?\n    GROUP BY b.servname, b.servrate";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $rno1, $billno1);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$sno = 0;
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
$subtotal = 0;
$footer = "";
$totalRows = mysqli_num_rows($result);
$rowCount = 0;
while ($row = mysqli_fetch_array($result)) {
    $sno++;
    $servname = $row["servname"];
    $servrate = $row["servrate"];
    $uname = $row["uname"];
    $html2 .=
        '<tr>
<td style="padding: 0 20px; text-transform: uppercase; font-size: 12px;">' .
        $sno .
        '.</td>
<td style="padding: 0 60px ; text-transform: uppercase; font-size: 12px;">' .
        $servname .
        '</td>
<td style="padding: 0 10px; text-transform: uppercase; font-size: 12px;">1</td>
<td style="padding: 0 10px; text-transform: uppercase; font-size: 12px;">' .
        $servrate .
        '.00</td>
</tr>';
    $rowCount++;
    if ($rowCount % 10 == 0 && $totalRows > 10) {
        $html2 .= '</tbody></table><pagebreak/><div class="next-page" style="padding-top: 40mm;"></div><table id="myTable" style="margin: 0 auto;">
        <tbody><span>----------------------------------------------------------------------------------------------------------------------------------------------------</span><tr>
        <th style="padding: 0 ; font-size: 12px;"></th>
        <th style="padding: 0px  60px; font-size: 12px;"></th>
        <th style="padding: 0px 10px; font-size: 12px;"></th>
        <th style="padding: 0px 10px; font-size: 12px;"></th>
        </tr><span>----------------------------------------------------------------------------------------------------------------------------------------------------</span>';
        $footer .=
            '<div id="html_footer"><span>----------------------------------------------------------------------------------------------------------------------------------------------------</span>Contd..</div>';
    }
}
$html2 .= "</tbody></table>";
$Last_footer =
    '</div><span>----------------------------------------------------------------------------------------------------------------------------------------------------</span><div class="container1" style="font-size: 12px;">
    <div class="wrapper">
        <div class="box a">Total Amount: &nbsp;&nbsp;<span class="txt">₹ ' .
    $totalPrice .
    '</span></div>
        <div class="box b" id="age">Discount: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="txt">₹' .
    ($totalAdj !== null ? $totalAdj : "₹ 0.00") .
    '</span></div>
    </div>
    <div class="wrapper">
        <div class="box a">Net Payable:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="txt">₹' .
    $paidAmount .
    '.00</span></div>
    </div>
    <div class="wrapper">
        <div class="box b" id="reg_date">Balance/Due: &nbsp;₹' .
    $balance .
    '</div>
    </div>
    <div class="wrapper">
        <div class="box a">Mode:&nbsp;&nbsp;&nbsp;<span class="txt">' .
    $status .
    '</span></div>
    </div>
    <div class="wrapper">
        <div class="box b" id="reg_date">Rupees: ' .
    getIndianCurrency($paidAmount) .
    ' </div>
    </div>
</div><span>----------------------------------------------------------------------------------------------------------------------------------------------------</span>
<div style="display: flex; justify-content: space-between; font-size:12px;">
    <div style="text-align: left; ">
        All Disputes Subject to Siliguri Jurisdiction Only
        &nbsp;&nbsp;&nbsp;E. & O. E. &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;User : 
        ' .
    $uname .
    '
</div>';
$mpdf->SetTitle("Bill Cum Receipt");
$mpdf->SetHeader("");
$mpdf->SetHTMLHeader($header);
$mpdf->SetFooter("");
$mpdf->SetHTMLFooter($footer);
$footerStyles =
    "<style>\n#html_footer {\n    position: fixed;\n    bottom: 0;\n    width: 100%;\n    text-align: right;\n}\n</style>";
$mpdf->WriteHTML($footerStyles);
$mpdf->WriteHTML(
    '<br><br><br><br><br><br><h5 style="text-align: center;"></h5>'
);
$mpdf->WriteHTML($html2);
$mpdf->SetFooter("");
$mpdf->SetHTMLFooter($Last_footer);
$css = file_get_contents("css/pdfcss.css");
$mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
$mpdf->defaultheaderline = 0;
$mpdf->defaultfooterline = 0;
$mpdf->Output();
