<?php
session_start();
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    $login_username = $_SESSION['username'];
} else {
    echo "<script>location.href='../../login';</script>";
    exit;
}
include 'header.php';
?>

<div class="content-wrapper py-4">
    <div class="container">
         <div class="content-header">
            <a href="#" onclick="history.back()" aria-label="Go back"><i class="fa fa-arrow-left"></i> Back</a>
        </div>
        <div class="card shadow-sm border-0">
            
             <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i>
                   Privacy Policy
                </div>
            <div class="card-body">
                <h2 class="card-title mb-4">Legal & Compliance Requirements</h2>
                
                <p class="mb-4">
                    As a provider of hospital management software, we are entrusted with the responsibility of managing
                    highly sensitive personal and medical information. Our systems are designed to maintain strict
                    compliance with national and international privacy regulations to ensure patient safety, maintain 
                    institutional trust, and avoid legal penalties.
                </p>

                <hr>
                <h4>1. Why Data is Collected</h4>
                <p>
                    Data collection in our hospital management system serves specific, legitimate purposes. We do not 
                    collect data without a defined medical, operational, or legal necessity.
                </p>
                <ul>
                    <li><strong>Clinical Purposes:</strong> Storing patient demographics, medical history, diagnoses, and treatment plans for accurate and efficient healthcare delivery.</li>
                    <li><strong>Operational Efficiency:</strong> Managing appointment scheduling, staff rosters, bed availability, pharmacy inventory, and laboratory workflows.</li>
                    <li><strong>Billing & Insurance:</strong> Generating invoices, processing insurance claims, and maintaining transaction records.</li>
                    <li><strong>Regulatory Compliance:</strong> Retaining medical records as required by healthcare authorities and government laws.</li>
                    <li><strong>Quality Improvement:</strong> Analyzing data for clinical audits, patient feedback, and performance monitoring.</li>
                    <li><strong>Security & Fraud Prevention:</strong> Logging access history and monitoring unusual activity to protect against unauthorized access.</li>
                </ul>

                <hr>
                <h4>2. Who Data is Shared With</h4>
                <p>
                    Patient and hospital data is shared only with authorized parties and under secure conditions.
                    All third-party access is governed by confidentiality agreements and, where applicable, Business Associate Agreements (BAA).
                </p>
                <ul>
                    <li><strong>Internal Medical Staff:</strong> Doctors, nurses, and allied professionals directly involved in patient care.</li>
                    <li><strong>Accredited Laboratories:</strong> For diagnostics and test reporting.</li>
                    <li><strong>Pharmacies:</strong> For prescription fulfillment and medicine stock tracking.</li>
                    <li><strong>Insurance Companies:</strong> For policy verification and claim settlements.</li>
                    <li><strong>Government Agencies:</strong> When legally required for public health monitoring, legal investigations, or epidemic reporting.</li>
                    <li><strong>Technology Providers:</strong> Cloud hosting, database management, and data backup services with security certifications (ISO 27001, HIPAA compliant data centers).</li>
                </ul>

                <hr>
                <h4>3. How Users Can Access, Update, or Delete Data</h4>
                <p>
                    In accordance with applicable privacy laws, patients and authorized hospital personnel have the following rights:
                </p>
                <ul>
                    <li><strong>Right to Access:</strong> Request a copy of personal and medical records in a readable format.</li>
                    <li><strong>Right to Correction:</strong> Update inaccurate or outdated personal details.</li>
                    <li><strong>Right to Deletion:</strong> Request removal of data, unless retention is legally required (e.g., minimum 3–7 years as per local health laws).</li>
                    <li><strong>Right to Restrict Processing:</strong> Limit how your data is used in non-clinical situations.</li>
                    <li><strong>Right to Data Portability:</strong> Receive an export of medical records for transfer to another provider.</li>
                </ul>
                <p>
                    All such requests can be made by contacting our Data Protection Officer at:
                    <a href="mailto:support@abhitechbot.in">support@abhitechbot.in</a>.  
                    Verification of identity will be required before fulfilling any request.
                </p>

                <hr>
                <h4>4. Data Security Measures</h4>
                <p>
                    To ensure compliance with privacy regulations, we implement the following safeguards:
                </p>
                <ul>
                    <li><strong>Encryption:</strong> All data in transit is protected by TLS 1.3 and data at rest is encrypted using AES-256.</li>
                    <li><strong>Role-Based Access Control (RBAC):</strong> Users can only access information relevant to their duties.</li>
                    <li><strong>Audit Logs:</strong> All system access and modifications are recorded for security monitoring.</li>
                    <li><strong>Secure Hosting:</strong> Data is stored in ISO 27001 certified and HIPAA-compliant servers.</li>
                    <li><strong>Regular Security Audits:</strong> Vulnerability scans and penetration testing are conducted periodically.</li>
                </ul>

                <hr>
                <h4>5. Risks of Not Having a Privacy Policy</h4>
                <p>
                    Operating without a clear privacy and compliance framework can lead to:
                </p>
                <ul>
                    <li>Loss of patient confidence and damage to institutional reputation.</li>
                    <li>Legal action and fines under national and international privacy regulations.</li>
                    <li>Suspension of operations due to regulatory intervention.</li>
                    <li>Increased exposure to data breaches and cyberattacks.</li>
                </ul>

                <hr>
                <h4>6. Applicable Laws and Regulations</h4>
                <p>
                    Our practices are designed to comply with multiple privacy and healthcare laws, including:
                </p>
                <ul>
                    <li><strong>HIPAA</strong> – Health Insurance Portability and Accountability Act (USA) for the protection of PHI (Protected Health Information).</li>
                    <li><strong>GDPR</strong> – General Data Protection Regulation (EU) for personal data rights of EU residents.</li>
                    <li><strong>DPDP Act</strong> – Digital Personal Data Protection Act (India) for privacy of Indian citizens’ data.</li>
                    <li><strong>IT Act 2000 & SPDI Rules</strong> (India) for sensitive personal data handling.</li>
                    <li><strong>National Health Data Management Policy</strong> (India) for standardization of healthcare data.</li>
                </ul>

                <hr>
                <h4>7. Support & Contact Details</h4>
                <p>
                    For any legal, compliance, or privacy-related inquiries, please reach out to our support team:
                </p>
                <ul class="list-group list-group-flush mb-3">
                    <li class="list-group-item">
                        <strong>Email:</strong>
                        <a href="mailto:support@abhitechbot.in" class="text-decoration-none">
                            support@abhitechbot.in
                        </a>
                    </li>
                    <li class="list-group-item">
                        <strong>Phone:</strong> +91 81012 02074 
                        <small class="text-muted">(Available 10AM - 6PM IST)</small>
                    </li>
                    <li class="list-group-item">
                        <strong>Live Chat:</strong>
                        <a href="https://wa.me/918101202074?text=Hello%20Rhythm%20Software%20Support%2C%20I%20need%20assistance%20with%20compliance%20or%20privacy-related%20matters."
                           target="_blank" class="btn btn-success btn-sm ms-2">
                            <i class="fa-brands fa-whatsapp"></i> Message us on WhatsApp
                        </a>
                    </li>
                </ul>
                <p>
                    Our compliance and support team is available during business hours to assist with any data protection queries,
                    access requests, or legal concerns.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
