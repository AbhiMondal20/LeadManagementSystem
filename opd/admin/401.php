<?php
    include('header.php');
?>
<div class="content-wrapper">
  <div class="container-full">

       <section class="error-page h-p100">
		<div class="container h-p100">
		  <div class="row h-p100 align-items-center justify-content-center text-center">
			  <div class="col-lg-7 col-md-10 col-12">
				  <div class="rounded30 p-50">
					  <!-- 🔒 Lottie Animation -->
					  <h1 class="mt-20">401</h1>
					  <h3>Unauthorized Access!</h3>
					  <p class="mt-15 mb-30">
						  You are not authorized to view this page. Please log in with valid credentials.
					  </p>
					  <div class="my-30">
						  <a href="../../logout" class="btn btn-info">Go to Login</a>
					  </div>
					  <h5 class="mb-15">-- OR --</h5>
					  <h4>Contact your administrator if you believe this is a mistake.</h4>
			      </div>							  			  
			  </div>				
		  </div>
		</div>
	</section>
  </div>
</div>

<!-- ✅ Include Lottie Player Script -->
<script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script>

<?php
    include('footer.php');
?>
