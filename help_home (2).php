<!DOCTYPE html>
<html>
<head>
<title>UVDESK | Home</title>
<link rel="stylesheet" href="socker_css/suka.css">
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 
<link rel="stylesheet" href="invent.css">
<style>
/*.col {
  width:10%;
  float:left;
}
.col2{
  width:90%;  
  float:left;
}
/*this is to increase the hieht of the nav bar
a{

     padding:12px; 
}*/
</style>
</head>
<!--<body style="background-image: url("/images/ments.jpg");background-color: #3B0B4F">-->
<body>
     <ul id="horiznav">
<div class="row">
 <div class="col">
      <div style="float:right">
  <!-- <li>
         <img src="socker_image/slogo2.jpg" alt="logo" style="width:60px;height:50px;border-radius: 50%">
  </li>--> 
  </div>
<li><a href="#" style="transform: skew(20deg)">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Home</a></li>
<li><a href="#" style="transform: skew(20deg);">Administration</a>
     <ul>
     <li><a href="login_help.php">Create New Ticket</a></li>
     <li><a href="search_ticket.php">Search Ticket</a></li>
     <!--<li><a href="#">New Match Record</a></li>-->
     </ul>
</li>
<li><a href="#" style="transform: skew(20deg); margin-right:20px">Reports</a>
     <ul>
      <!--<li><a href="list_incident.php">View Calls</a></li>-->
      <li><a href="tickets_dashboard.php">Incidents Dashboard</a></li>
     <!-- <li><a href="list_unresolved.php">Unresolved Tickets</a></li>-->
    <!-- <li><a href="#">Search Ticket</a></li>-->
     <!--<li><a href="#">Item 3.3</a></li>-->
     </ul>
</li>
<li><a href="#" style="transform: skew(20deg);">About Us</a>
     <ul>
     <li><a href="ourteam_about.html">Our Team</a></li>
     <li><a href="#">About UVDESK</a></li>
     <li><a href="contactus.html">Contact Us</a></li>
     </ul>
</li>
<span>
    &nbsp;&nbsp;&nbsp; 
</span>
<li>
  <inupt type="submit"><a href="admin_login.php" style="transform: skew(20deg); margin-right:20px">&nbsp;&nbsp;&nbsp; Admin Log In</a> </inupt>   
</li>


<!--<div style="float: left">
    
         <img src="socker_image/slogo2.jpg" alt="logo" style="width:60px;height:50px;border-radius: 50%">
 
</div>-->

       

<!--<li><a href="#" style="transform: skew(20deg);padding:16px">Item 1</a></li>-->

  
<div class="slideshow-container">
    <!-- Full-width images with number and caption text -->
  <div class="mySlides fade">
  <div class="numbertext"> <img src="images/fac_logo.jpg" alt="logo" style="width:60px;height:50px;border-radius: 50%"></div>
 <img src="images/h1.jpg" style="width:100%;">
    <!--<div class="text">Socker</div>-->
  </div>
  <!-- Full-width images with number and caption text -->
  <div class="mySlides fade">
   <!-- <div class="numbertext">1 / 5</div>-->
   <div class="numbertext"> <img src="images/fac_logo.jpg" alt="logo" style="width:60px;height:50px;border-radius: 50%"></div>
    <img src="images/h1.jpg" style="width:100%;">
    <!--<div class="text">Socker</div>-->
  </div>

  <div class="mySlides fade">
   <!-- <div class="numbertext">2 / 5</div>-->
   <div class="numbertext"> <img src="images/fac_logo.jpg" alt="logo" style="width:60px;height:50px;border-radius: 50%"></div>
     <img src="images/h2.jpg" style="width:100%">
    <!--<div class="text">Socker</div>-->
  </div>

  <div class="mySlides fade">
   <!-- <div class="numbertext">3 / 5</div>-->
   <div class="numbertext"> <img src="images/fac_logo.jpg" alt="logo" style="width:60px;height:50px;border-radius: 50%"></div>
    <img src="images/h3.jpg" style="width:100%">
    <!--<div class="text">Socker</div>-->
  </div>
 </div>


<script type="text/javascript">
	function togglesidebar(){
		document.getElementById("sidebar").classList.toggle('active');
	}
</script>
<script type="text/javascript">
	//alert("Welcome to this page");
var slideIndex = 1;
showSlides();

function showSlides() {
  var i;
  var slides = document.getElementsByClassName("mySlides");
  for (i = 0; i < slides.length; i++) {
    slides[i].style.display = "none";
  }
  slideIndex++;
  if (slideIndex > slides.length) {slideIndex = 1}
  slides[slideIndex-1].style.display = "block";
  setTimeout(showSlides, 4000); // Change image every 2 seconds
}	
</script>

</body>
</html>