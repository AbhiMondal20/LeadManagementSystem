

<!-- Keyboard Shortcuts Modal -->
<div class="modal fade kryboardshortcuts" tabindex="-1" role="dialog" aria-labelledby="keyboardShortcutsLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <!-- Header -->
      <div class="modal-header bg-primary text-white">
        <h4 class="modal-title" id="keyboardShortcutsLabel">
          <i class="fa-solid fa-keyboard me-2"></i> Keyboard Shortcuts
        </h4>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Body -->
    <div class="modal-body" style="max-height: 70vh; overflow-y: scroll;">
        <div class="table-responsive">
          <table class="table table-bordered table-striped align-middle">
            <thead class="table-light">
              <tr>
                <th style="width: 30%;">Shortcut Key</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <!-- Dashboard & Patient -->
              <tr><td><kbd>Ctrl</kbd> + <kbd>D</kbd></td><td>Open Dashboard</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>P</kbd></td><td>Open Patient List</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>Shift</kbd>+ <kbd>N</kbd></td><td>New Patient Registration</td></tr>

              <!-- Billing -->
              <tr><td><kbd>Ctrl</kbd> + <kbd>B</kbd></td><td>Open Billing Section</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>O</kbd></td><td>OPD Billing</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>U</kbd></td><td>Due Payment</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>T</kbd></td><td>Return Billing</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>M</kbd></td><td>Money Receipt</td></tr>

              <!-- Masters -->
              <tr><td><kbd>Ctrl</kbd> + <kbd>1</kbd></td><td>Department Master</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>2</kbd></td><td>Doctor Master</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>3</kbd></td><td>Category Master</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>4</kbd></td><td>Test Master</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>5</kbd></td><td>Payment Mode</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>6</kbd></td><td>User Master</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>7</kbd></td><td>User Access Master</td></tr>

              <!-- Reports -->
              <tr><td><kbd>Ctrl</kbd> + <kbd>R</kbd></td><td>Open Reports Menu</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>1</kbd></td><td>Radiology Reports</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>2</kbd></td><td>Pathology Reports</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>3</kbd></td><td>Total Amount Report</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>4</kbd></td><td>User Wise Bill Report</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>5</kbd></td><td>Daily Cash Bill Report</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>6</kbd></td><td>Return Bill Report</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>7</kbd></td><td>Due Bill Report</td></tr>

              <!-- Appointment & Shares -->
              <tr><td><kbd>Ctrl</kbd> + <kbd>A</kbd></td><td>View Appointment List</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>Shift</kbd> + <kbd>D</kbd></td><td>Doctor Share Calculate</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>Shift</kbd> + <kbd>C</kbd></td><td>Centre Share Calculate</td></tr>

              <!-- Settings -->
              <tr><td><kbd>Ctrl</kbd> + <kbd>S</kbd></td><td>Open Settings</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>W</kbd></td><td>WhatsApp API Settings</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>E</kbd></td><td>Webhook Settings</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>H</kbd></td><td>WhatsApp Chat</td></tr>
              <tr><td><kbd>Alt</kbd> + <kbd>T</kbd></td><td>WhatsApp Templates</td></tr>

              <!-- New Utility Shortcuts -->
              <tr><td><kbd>Ctrl</kbd> + <kbd>F</kdb></td><td>Focus Search Box</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>Y</kdb></td><td>System Settings</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>I</kdb></td><td>Profile Page</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>Alt</kbd> + <kbd>N</kbd></td><td>Notifications</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>H</kdb></td><td>Help Page</td></tr>
              <tr><td><kbd>Ctrl</kbd> + <kbd>L</kdb></td><td>Logout</td></tr>
              <tr><td><kbd>F2</kdb></td><td>Toggle Fullscreen Mode</td>
            
              <!-- General -->
              <tr><td><kbd>Ctrl</kbd> + <kbd>K</kbd></td><td>Show this Keyboard Shortcut Guide</td></tr>
              <tr><td><kbd>Esc</kbd></td><td>Close any open modal or popup</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
      </div>

    </div>
  </div>
</div>

<footer class="main-footer d-flex justify-content-between align-items-center">
    
    <?php
            if($clinicId == 2){
                echo '&copy; Ramkrishna IVF Centre';
            }else{
               echo '<div>
                    Powered by &copy;
                    <a href="https://abhitechbot.in" target="_blank">AbhiTechBot</a>
                    <script>document.write(new Date().getFullYear())</script>
                    <a href="https://abhitechbot.in" target="_blank">Rhythm E-Clinic Solutions 4.2</a>
                </div>
                <div>
                    <a href="privacy-policy" class="text-decoration-none">Privacy Policy</a>
                </div>';
            }
        ?>
</footer>

<!-- Net check -->
<script src="js/netCheck.js"></script>
<!-- Vendors -->
<script src="js/vendors.min.js"></script>
<script src="../assets/vendor_components/datatable/datatables.min.js"></script>
<!--Echarts-->
<script src="https://cdnjs.cloudflare.com/ajax/libs/echarts/6.0.0/echarts.min.js" integrity="sha512-4/g9GAdOdTpUP2mKClpKsEzaK7FQNgMjq+No0rX8XZlfrCGtbi4r+T/p5fnacsEC3zIAmHKLJUL7sh3/yVA4OQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<!--InputMask Js-->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.9/jquery.inputmask.min.js" integrity="sha512-F5Ul1uuyFlGnIT1dk2c4kB4DBdi5wnBJjVhL7gQlGh46Xn0VhvD8kgxLtjdZ5YN83gybk/aASUAlpdoWUjRR3g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<!-- External libraries (before scripts that use them) -->
<!--<script src="https://unpkg.com/feather-icons"></script>-->
<!--<script src="js/apexcharts.js"></script>-->
<!-- Your app scripts -->

<script src="js/template.js"></script>
<script src="js/pages/dashboard4.js"></script>
<script src="js/pages/validation.js"></script>
<script src="js/pages/form-validation.js"></script>
<script src="js/pages/advanced-form-element.js"></script>
<script src="js/pages/dashboard.js"></script>
<script src="js/pages/data-table.js"></script>
<script src="js/pages/invoice.js"></script>
<script src="../assets/vendor_components/JqueryPrintArea/jquery.PrintArea.js"></script>


<script>
flatpickr("#from", {
    maxDate: "today",
    allowInput: false
});

flatpickr("#to", {
    maxDate: "today",
    allowInput: false
});
</script>


<style>
    #themeIcon.fa-moon {
        color: white;
    }

    #themeIcon.fa-sun {
        color: gold;
    }
</style>

<script>
    function goBack() {
        window.history.back();
    }
</script>

<script>
    const toggleBtn = document.getElementById('themeToggle');
    const body = document.getElementById('body');
    const themeIcon = document.getElementById('themeIcon');

    // Load saved theme
    if (localStorage.getItem('theme') === 'dark') {
        body.classList.add('dark-mode');
        themeIcon.classList.remove('fa-moon');
        themeIcon.classList.add('fa-sun');
    }

    toggleBtn.addEventListener('click', () => {
        body.classList.toggle('dark-mode');
        const isDark = body.classList.contains('dark-mode');

        // Toggle icon
        if (isDark) {
            themeIcon.classList.remove('fa-moon');
            themeIcon.classList.add('fa-sun');
        } else {
            themeIcon.classList.remove('fa-sun');
            themeIcon.classList.add('fa-moon');
        }

        // Save preference
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });
</script>



<!-- ✅ Keyboard Shortcuts -->
<script>
document.addEventListener("keydown", function (e) {
    // Prevent shortcuts inside form fields
    if (["INPUT", "TEXTAREA", "SELECT"].includes(e.target.tagName)) return;

    const openInNewTab = (url) => window.open(url, "_blank");

    // ✅ Ctrl + K → Open Shortcut Help Modal
    if (e.ctrlKey && e.key.toLowerCase() === "k") {
        e.preventDefault();
        var modal = new bootstrap.Modal(document.querySelector(".kryboardshortcuts"));
        modal.show();
    }

    // ✅ DASHBOARD & PATIENT
    if (e.ctrlKey && e.key.toLowerCase() === "d") { e.preventDefault(); openInNewTab("index"); }
    if (e.ctrlKey && e.key.toLowerCase() === "p") { e.preventDefault(); openInNewTab("opd_patient_registration_list"); }
    if (e.ctrlKey && e.shiftKey && e.key.toLowerCase() === "n") { e.preventDefault(); openInNewTab("opd_patient_registration"); }

    // ✅ BILLING
    if (e.ctrlKey && e.key.toLowerCase() === "b") { e.preventDefault(); openInNewTab("opd_billing"); }
    if (e.ctrlKey && e.key.toLowerCase() === "u") { e.preventDefault(); openInNewTab("due_payment"); }
    if (e.ctrlKey && e.key.toLowerCase() === "t") { e.preventDefault(); openInNewTab("bill_return"); }
    if (e.ctrlKey && e.key.toLowerCase() === "m") { e.preventDefault(); openInNewTab("money_receipt_list"); }

    // ✅ MASTERS (Ctrl + 1 - 6)
    if (e.ctrlKey && e.key === "1") { e.preventDefault(); openInNewTab("dept_master"); }
    if (e.ctrlKey && e.key === "2") { e.preventDefault(); openInNewTab("doctor_master"); }
    if (e.ctrlKey && e.key === "3") { e.preventDefault(); openInNewTab("category_master"); }
    if (e.ctrlKey && e.key === "4") { e.preventDefault(); openInNewTab("test_master"); }
    if (e.ctrlKey && e.key === "5") { e.preventDefault(); openInNewTab("payment_mode"); }
    if (e.ctrlKey && e.key === "6") { e.preventDefault(); openInNewTab("users"); }
    if (e.ctrlKey && e.key === "7") { e.preventDefault(); openInNewTab("users_access_master"); }

    // ✅ REPORTS
    if (e.ctrlKey && e.key.toLowerCase() === "r") { e.preventDefault(); openInNewTab("radiology_report_upload"); }
    if (e.altKey && e.key === "1") { e.preventDefault(); openInNewTab("radiology_report_upload"); }
    if (e.altKey && e.key === "2") { e.preventDefault(); openInNewTab("path_result_entry"); }
    if (e.altKey && e.key === "3") { e.preventDefault(); openInNewTab("total-amount-report"); }
    if (e.altKey && e.key === "4") { e.preventDefault(); openInNewTab("user-wise-bill-report"); }
    if (e.altKey && e.key === "5") { e.preventDefault(); openInNewTab("daily-cash-bill-report"); }
    if (e.altKey && e.key === "6") { e.preventDefault(); openInNewTab("return-bill-report"); }
    if (e.altKey && e.key === "7") { e.preventDefault(); openInNewTab("due-bill-report"); }

    // ✅ APPOINTMENT & SHARE
    if (e.ctrlKey && e.key.toLowerCase() === "a") { e.preventDefault(); openInNewTab("opd_appointments"); }
    if (e.ctrlKey && e.shiftKey && e.key.toLowerCase() === "d") { e.preventDefault(); openInNewTab("doctor_share"); }
    if (e.ctrlKey && e.shiftKey && e.key.toLowerCase() === "c") { e.preventDefault(); openInNewTab("centre_share"); }

    // ✅ SETTINGS & SYSTEM
    if (e.ctrlKey && e.key.toLowerCase() === "s") { e.preventDefault(); openInNewTab("whatsaapapi"); }
    if (e.altKey && e.key.toLowerCase() === "w") { e.preventDefault(); openInNewTab("whatsaapapi"); }
    if (e.altKey && e.key.toLowerCase() === "e") { e.preventDefault(); openInNewTab("whatsaapwebhook"); }
    if (e.altKey && e.key.toLowerCase() === "h") { e.preventDefault(); openInNewTab("wb_chat"); }
    if (e.altKey && e.key.toLowerCase() === "t") { e.preventDefault(); openInNewTab("whatsapp_template"); }

    // ✅ NEW FEATURES
    if (e.ctrlKey && e.key.toLowerCase() === "f") { e.preventDefault(); document.getElementById("searchInput")?.focus(); } // Search
    if (e.ctrlKey && e.key.toLowerCase() === "l") { e.preventDefault(); openInNewTab("../../logout"); } // Logout
    if (e.ctrlKey && e.altKey && e.key.toLowerCase() === "n") { e.preventDefault(); document.querySelector("bounceIn")?.focus();  } // Notifications
    if (e.ctrlKey && e.key.toLowerCase() === "y") { e.preventDefault(); openInNewTab("settings"); } // Settings
    if (e.ctrlKey && e.key.toLowerCase() === "i") { e.preventDefault(); openInNewTab("profile"); } // Profile
    if (e.ctrlKey && e.key.toLowerCase() === "h") { e.preventDefault(); openInNewTab("help"); } // Help

    // ✅ Full Screen Toggle (F11 alternative)
    if (e.key === "F2") {
        e.preventDefault();
        if (!document.fullscreenElement) document.documentElement.requestFullscreen();
        else document.exitFullscreen();
    }

    // ✅ ESC → Close Modal
    if (e.key === "Escape") {
        document.querySelectorAll(".modal.show").forEach(m => {
            const modalInstance = bootstrap.Modal.getInstance(m);
            if (modalInstance) modalInstance.hide();
        });
    }
});
</script>



</body>

</html>