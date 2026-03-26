<?php
    session_start();
    if (isset($_SESSION['login']) && $_SESSION['login'] == true) {
        $username = $_SESSION['username'];
    } else {
        echo "<script>location.href='../../index';</script>";
    }
    include('header.php');
    // checkPageAccess($conn, 'Dashboard', 'view');
    
    // if (!checkPageAccess($conn, 'Dashboard', 'view')) {
    // echo "<script>location.href='profile';</script>";.
    // exit;
    //     }
?>


<div class="content-wrapper">
  <div class="container-full">
    <!-- Greeting Card -->
    <div class="widget-row">
      <div class="widget greeting-widget">
        <div class="greet-left">
          <div class="greet-emoji">🏥</div>
          <div>
            <div class="greet-line">Welcome back,</div>
            <div class="greet-name"><?= htmlspecialchars($_SESSION['clinic_name'] ?? 'Rhythm '); ?></div>
            <div class="greet-sub" id="greetingMessage"></div>
          </div>
        </div>
        <div class="greet-right">
          <div class="ads-slider" id="adsSlider">
            <div class="ads-track">
              <a class="ads-slide active" href="https://abhitechbot.in/" target="_blank">
                <img src="../images/ads/ad1.png" alt="Abhitechbot digital Marketing Agency">
              </a>
              <a class="ads-slide" href="https://abhitechbot.in/" target="_blank">
                <img src="../images/ads/ad3.png" alt="Abhitechbot Software development Services">
              </a>
              <a class="ads-slide" href="https://abhitechbot.in/" target="_blank">
                <img src="../images/ads/ad2.png" alt="Abhitechbot digital Marketing Agency">
              </a>
              <a class="ads-slide" href="https://abhitechbot.in/" target="_blank">
                <img src="../images/ads/ad4.png" alt="Abhitechbot App development Services">
              </a>
            </div>
            <button class="ads-nav prev" type="button" aria-label="Previous">‹</button>
            <button class="ads-nav next" type="button" aria-label="Next">›</button>
            <div class="ads-dots" aria-label="Ads pagination"></div>
          </div>
        </div>
      </div>
    </div>
    <!-- Tile Grid -->
    <div class="tile-grid">
      <!-- New OPD -->
      <?php if (canPerformAction($conn, 'opd_patient_registration', 'view')): ?>
      <a class="tile" href="opd_patient_registration" aria-label="New OPD">
        <div class="tile-icon bg-curve-1"><i class="fa-solid fa-user-plus"></i></div>
        <div class="tile-body">
          <div class="tile-title">New Patient</div>
          <div class="tile-value" id="newOPD">0</div>
        </div>
      </a>
      <?php endif; ?>

      <!-- Old OPD -->
      <?php if (canPerformAction($conn, 'opd_patient_registration', 'view')): ?>
      <a class="tile" href="opd_patient_registration?filter=old" aria-label="All Patient">
        <div class="tile-icon bg-curve-2"><i class="fa-solid fa-user-check"></i></div>
        <div class="tile-body">
          <div class="tile-title">All Patient</div>
          <div class="tile-value" id="oldOPD">0</div>
        </div>
      </a>
      <?php endif; ?>
      <!-- Collection -->
      <?php if (canPerformAction($conn, 'opd_billing_report', 'view')): ?>
      <a class="tile" href="opd_patient_registration_list" aria-label="Collection">
        <div class="tile-icon bg-curve-3"><i class="fa-solid fa-rupee-sign"></i></div>
        <div class="tile-body">
          <div class="tile-title">Collection</div>
          <div class="tile-value" id="collection">₹0</div>
        </div>
      </a>
      <?php endif; ?>
      <!-- Return Amount -->
      <?php if (canPerformAction($conn, 'opd_billing', 'view')): ?>
          <a class="tile" href="bill_return" aria-label="Return Amount">
            <div class="tile-icon bg-curve-4"><i class="fa-solid fa-rotate-left"></i></div>
            <div class="tile-body">
              <div class="tile-title">Return Amount</div>
              <div class="tile-value" id="returnAmount">₹0</div>
            </div>
          </a>
      <?php endif; ?>
      <!-- Today Collection -->
      <?php if (canPerformAction($conn, 'opd_billing', 'view')): ?>
          <a class="tile" href="money_receipt_list" aria-label="Today Collection">
            <div class="tile-icon bg-curve-5"><i class="fa-solid fa-calendar-day"></i></div>
            <div class="tile-body">
              <div class="tile-title">Today Collection</div>
              <div class="tile-value" id="todayCollection">₹0</div>
            </div>
          </a>
      <?php endif; ?>

      <!-- Monthly Collection -->
      <?php if (canPerformAction($conn, 'opd_billing', 'view')): ?>
          <a class="tile" href="money_receipt_list" aria-label="Monthly Collection">
            <div class="tile-icon bg-curve-6"><i class="fa-solid fa-calendar-alt"></i></div>
            <div class="tile-body">
              <div class="tile-title"><?= date('F'); ?> Collection</div>
              <div class="tile-value" id="monthlyCollection">₹0</div>
            </div>
          </a>
      <?php endif; ?>

      <!-- Total Collection -->
      <?php if (canPerformAction($conn, 'opd_billing', 'view')): ?>
          <a class="tile" href="money_receipt_list" aria-label="Total Collection">
            <div class="tile-icon bg-curve-7"><i class="fa-solid fa-chart-line"></i></div>
            <div class="tile-body">
              <div class="tile-title">Total Collection</div>
              <div class="tile-value" id="totalCollection">₹0</div>
            </div>
          </a>
      <?php endif; ?>

      <!-- Online Bookings -->
      <?php if (canPerformAction($conn, 'opd_appointments', 'view')): ?>
          <a class="tile" href="opd_appointments" aria-label="Online Bookings">
            <div class="tile-icon bg-curve-8"><i class="fa-solid fa-calendar-days"></i></div>
            <div class="tile-body">
              <div class="tile-title">Appointments</div>
              <div class="tile-value" id="onlineBookings">0</div>
            </div>
          </a>
      <?php endif; ?>
    </div> <!-- /.tile-grid -->
    <!-- Lower Row: Patient History + Doctor List -->
        <div class="two-col-widget">
            <?php if (canPerformAction($conn, 'opd_patient_registration', 'view')): ?>
                <!-- PATIENT HISTORY -->
                <div class="card-section">
                    <div class="section-header">Patient History</div>
                    <div class="section-body scroll-box" id="paymentsList"></div>
                </div>
            <?php endif; ?>
            <?php if (canPerformAction($conn, 'doctor_master', 'view')): ?>
                <div class="card-section">
                    <div class="section-header">Doctor List</div>
                    <div class="section-body scroll-box" id="DoctorList"></div>
                </div>
            <?php endif; ?>
        </div>
    <!-- Chart row (keeps original chart) -->
    <?php if (canPerformAction($conn, 'opd_appointments', 'view')): ?>
        <div class="box chart-box">
          <div class="box-header"><h4 class="box-title">Admission by Division</h4></div>
          <div class="box-body chart-area"><canvas id="admissionChart"></canvas></div>
        </div>
    <?php endif; ?>
  </div>
</div>


<!--Ads slider script-->
    <script>
(function(){
  const slider = document.getElementById("adsSlider");
  if(!slider) return;

  const slides = Array.from(slider.querySelectorAll(".ads-slide"));
  const dotsWrap = slider.querySelector(".ads-dots");
  const prevBtn = slider.querySelector(".ads-nav.prev");
  const nextBtn = slider.querySelector(".ads-nav.next");

  let idx = 0;
  let timer = null;
  const intervalMs = 3000;

  // Build dots
  const dots = slides.map((_, i) => {
    const b = document.createElement("button");
    b.type = "button";
    b.addEventListener("click", () => go(i));
    dotsWrap.appendChild(b);
    return b;
  });

  function render(){
    slides.forEach((s, i) => s.classList.toggle("active", i === idx));
    dots.forEach((d, i) => d.classList.toggle("active", i === idx));
  }

  function go(i){
    idx = (i + slides.length) % slides.length;
    render();
    restart();
  }

  function next(){ go(idx + 1); }
  function prev(){ go(idx - 1); }

  function start(){
    if(slides.length <= 1) return;
    timer = setInterval(next, intervalMs);
  }

  function stop(){
    if(timer) clearInterval(timer);
    timer = null;
  }

  function restart(){ stop(); start(); }

  prevBtn?.addEventListener("click", prev);
  nextBtn?.addEventListener("click", next);

  slider.addEventListener("mouseenter", stop);
  slider.addEventListener("mouseleave", start);

  render();
  start();
})();
</script>


<script>
document.addEventListener("DOMContentLoaded", function() {
    const greetingElement = document.getElementById("greetingMessage");

    // ✅ Session data from PHP (safely encoded)
    const userName = <?= json_encode($_SESSION['UNAME'] ?? 'User'); ?>;
    const userRole = <?= json_encode($_SESSION['role'] ?? 'Admin'); ?>;

    const hour = new Date().getHours();
    let greeting = "";

    if (hour < 12) {
        greeting = "🌅 Good Morning";
    } else if (hour < 17) {
        greeting = "☀️ Good Afternoon";
    } else if (hour < 24) {
        greeting = "🌇 Good Evening";
    } else {
        greeting = "🌙 Good Night";
    }

    // ✅ Proper display: if role is admin, say “Admin”; otherwise show user name
    greetingElement.textContent = `${greeting}, ${userRole === 'admin' ? 'Admin' : userName}!`;
});
</script>




<script>
    let admissionChart;
    async function fetchChartData() {
        try {
            const response = await fetch('load/admission_by_division.php');

            if (!response.ok) {
                throw new Error(`Error: ${response.status}`);
            }

            const data = await response.json();

            if (data.error) {
                console.error(data.error);
                return;
            }

            const labels = data.map(item => item.servname);
            const values = data.map(item => item.total_admissions);

            const ctx = document.getElementById('admissionChart').getContext('2d');

            // Destroy previous chart instance if exists
            if (admissionChart) {
                admissionChart.destroy();
            }

            // Create new chart
            admissionChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Total Admissions',
                        data: values,
                        backgroundColor: 'rgba(54, 162, 235, 0.6)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'top' },
                        title: { display: true, text: 'Admissions by Division' }
                    }
                }
            });

        } catch (error) {
            console.error('Failed to load chart data:', error);
        }
    }
    fetchChartData();
</script>
<script>
    function formatDate(dateStr) {
        if (!dateStr) return 'Unknown Date';
        const date = new Date(dateStr);
        return new Intl.DateTimeFormat('en-US', {
            weekday: 'long',
            day: 'numeric',
            month: 'long'
        }).format(date);  // e.g., "Saturday, 26 July"
    }

    function fetchDashboardData() {
        fetch('load/dashboard_data.php')
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    console.error(data.error);
                    return;
                }

                // Update core metrics
                document.getElementById('newOPD').textContent = data.newOPD;
                document.getElementById('oldOPD').textContent = data.oldOPD;
                document.getElementById('collection').textContent = '₹' + parseFloat(data.collection).toFixed(2);
                document.getElementById('returnAmount').textContent = '₹' + parseFloat(data.returnAmount).toFixed(2);
                document.getElementById('todayCollection').textContent = '₹' + parseFloat(data.todayCollection).toFixed(2);
                document.getElementById('monthlyCollection').textContent = '₹' + parseFloat(data.monthlyCollection).toFixed(2);
                document.getElementById('totalCollection').textContent = '₹' + parseFloat(data.totalCollection).toFixed(2);
                document.getElementById('onlineBookings').textContent = data.onlineBookings;

                // Update Patients List
                const paymentsList = document.getElementById('paymentsList');
                paymentsList.innerHTML = '';  // Clear existing list
                data.payments.forEach(payment => {
                    const formattedDate = formatDate(payment.date);  // Format date here
                    const entry = document.createElement('div');
                    entry.innerHTML = `
                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <a href="opd-billing2?opid=${payment.opid}&rno=${payment.rno}" class="text-muted hover-primary"><i class="fa-solid fa-link"></i> ${payment.name}</a>
                            <h5 class="my-5">${payment.phone}</h5>
                            <h5 class="my-5">${payment.address}</h5>
                        </div>
                        <div>
                            <h5 class="my-5"><a href="opd-billing2?opid=${payment.opid}&rno=${payment.rno}" class="btn btn-primary hover-primary">Billing</a></h5>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-end mb-15 py-10 bb-dashed border-bottom">
                        <div>
                            <p class="mb-0 text-muted"><i class="fa-regular fa-clock"></i> ${formattedDate}</p>
                        </div>
                        <div>
                            <div class="dropdown">
                                <a data-bs-toggle="dropdown" href="#" class="base-font"><i class="fa-solid fa-ellipsis text-muted"></i></a>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <a class="dropdown-item" href="update-reg?id=${payment.id}&rno=${payment.rno}"><i class="fa-solid fa-pen-to-square"></i> Update</a>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                    paymentsList.appendChild(entry);
                });
                if (data.payments.length === 0) {
                    paymentsList.innerHTML = '<p>No recent patients today.</p>';
                }

                // Update Doctors List
                const doctorList = document.getElementById('DoctorList');
                doctorList.innerHTML = ''; 
                data.doctors.forEach(doctor => {  // Changed from data.sqlDoctor to data.doctors
                    const entry = document.createElement('div');
                    entry.innerHTML = `
                    <div class="d-flex align-items-center mb-30">
                        <div class="me-15">
                            <img src="${doctor.img && doctor.img !== 'Unknown' ? doctor.img : '../images/avatar/avatar-1.png'}" 
                     class="avatar avatar-lg rounded10 bg-primary-light" 
                     alt="${doctor.name}" />
                        </div>
                        <div class="d-flex flex-column flex-grow-1 fw-500">
                            <a href="update_doctor_master?srno=${doctor.srno}" class="text-dark hover-primary mb-1 fs-16">${doctor.name}</a>
                            <span class="text-fade">${doctor.dept}</span>  
                        </div>
                        <div class="dropdown">
                            <a class="px-10 pt-5" href="#" data-bs-toggle="dropdown"><i class="fa-solid fa-ellipsis text-muted"></i></a>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a class="dropdown-item flexbox" href="#">
                                    <span>Patients</span>
                                    <span class="badge badge-pill badsge-default text-dark">${doctor.total_patients}</span> 
                                </a>
                            </div>
                        </div>
                    </div>
                `;
                    doctorList.appendChild(entry);  // Corrected to append to doctorList
                });
                if (data.doctors.length === 0) {
                    doctorList.innerHTML = '<p>No doctors available.</p>';  // Fallback message
                }
            })
            .catch(error => console.error('Fetch error:', error));  // Fixed syntax
    }

    // Load initially and refresh every 10 seconds
    fetchDashboardData();
    setInterval(fetchDashboardData, 1000000);
</script>


<?php
    include('footer.php');
?>