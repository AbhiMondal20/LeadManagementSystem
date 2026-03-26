<?php
session_start();

// Check login
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    $login_username = $_SESSION['username'];
} else {
    echo "<script>location.href='../../login';</script>";
    exit;
}

include 'header.php';
date_default_timezone_set("Asia/Kolkata");
?>



<div class="content-wrapper">
    <div class="container-full">

       <div class="content-header">
            <a href="#" onclick="history.back()" aria-label="Go back"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <!-- Page Content -->
        <div class="content-body py-4">
            <div class="container">
                        <div class="card-header bg-primary text-white">
                            <i class="fa-solid fa-clipboard-list me-1"></i>
                            Help & Support
                        </div>
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <p class="card-text mt-4">
                            If you need assistance, please contact our support team using one of the methods below:
                        </p>

                        <ul class="list-group list-group-flush mb-3">
                            <li class="list-group-item">
                                <strong>Email:</strong>
                                <a href="mailto:support@abhitechbot.in" class="text-decoration-none">
                                    support@abhitechbot.in
                                </a>
                            </li>
                            <li class="list-group-item">
                                <strong>Phone:</strong>
                                +91 81012 02074
                                <small class="text-muted">(Available 10AM - 6PM IST)</small>
                            </li>
                            <li class="list-group-item">
                                <strong>Live Chat:</strong>
                                <a href="https://wa.me/918101202074?text=Hello%20Rhythm%20Software%20Support%2C%20I%20need%20assistance%20with%20your%20services."
                                    target="_blank" class="btn btn-success btn-sm ms-2">
                                    <i class="fa-brands fa-whatsapp"></i> Message us on WhatsApp
                                </a>
                            </li>
                        </ul>

                        <p class="mb-0">
                            Our team is here to help you with any issues, questions, or feedback you may have.
                        </p>
                    </div>
                </div>
            </div>
        </div>


    </div>
</div>

<script>
    function goBack() {
        window.history.back();
    }
</script>

<?php include('footer.php'); ?>