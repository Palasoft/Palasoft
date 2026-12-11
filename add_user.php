<html>
<head>
<link rel="stylesheet" href="login.css"> 
</head>
<body>

<form class="form" method="POST">
  <div class="title" style="text-align:center">Welcome</div>
  <div class="subtitle" style="text-align:center">Let's create your account!</div>
   <div class="input-container ic1">
    <input id="username" name="username" class="input" type="text" placeholder=" " />
    <div class="cut"></div>
    <label for="username" class="placeholder">User name</label>
  </div>
 <!-- <div class="input-container ic2">
    <input id="lastname" name ="lastname" class="input" type="text" placeholder=" " />
    <div class="cut"></div>
    <label for="lastname" class="placeholder">Last name</label>
  </div>-->
  <div class="input-container ic2">
    <input id="password" name ="password" class="input" type="password" placeholder=" " />
    <div class="cut cut-short"></div>
    <label for="password" class="placeholder">password</>
  </div>
  <br>
   <div class="p-t-10">
     <!--<label class="radio-container m-r-45"style="color: white">-->
      <input type="radio" checked="checked" name="usertype"
       <?php if (isset($usertype)&& $usertype=="Cashier") echo "checked";?>
           value="Cashier">
           <label for="Cashier" style= "color: white">Cashier</label>
               <span class="checkmark"></span>
       
                                       <!-- <label class="radio-container m-r-45"style="color: white">-->
                                            <input type="radio" name="usertype"
                                            <?php if (isset($usertype)&& $usertype=="Addmin") echo "checked";?>
                                              value="Addmin">
                                               <label for="Admin" style= "color: white">Admin</label>
                                            <span class="checkmark"></span>
                                       
                                         <!--<label class="radio-container"style="color: white">-->
                                            <input type="radio" name="usertype"
                                            <?php if (isset($usertype)&& $usertype=="Supper") echo "checked";?> 
                                            value="Supper">
                                             <label for="Super User" style= "color: white">Super User</label>
                                            <span class="checkmark"></span>
                                        </label>
                                    </div>
                                    
     <!--                              <input type="radio" id="red" name="color" value="red" checked>
    <label for="red">red</label>
    <input type="radio" name="color" id="green" value="green">
    <label for="green">green</label>-->
                                    
  <button type="submit" class="submit" name="submit" id="submit">submit</button>
</div>   
  </form>
  
</body>
</html>

<?php
include 'connectBukka.php';
$conn = OpenCon();
//REPLACE or INSERT IGNORE is used instead of INSERT to avoid duplicate records insert
if(isset($_POST['submit'])){
    echo "thank you for the test";
$sql = "INSERT INTO myusers(username,password,user_type)

VALUES ('$_POST[username]','$_POST[password]','$_POST[usertype]')";

if ($conn->query($sql) === TRUE) {
   //echo "New record created successfully";
   echo "Welcome";
   echo $_POST['usertype'].''."Added Successfully";
} else {
    echo "Error: " . $sql . "<br>" . $conn->error;
}
header("Location:");
    exit;
CloseCon($conn);
//$conn->close();
}
?>
<?php

if(isset($_POST['submit'])){
 echo "Thank you for the test"; 
    $subject = "New user Signup"; 
    $subject2 = "NoReply@BR-Soft"; 
    //$to = $_POST['emailto'];
    $to =   "palasoft.paulc@gmail.com";
    $name= $_POST['username'];
    $from = $_POST['username'];

   
    $message =  $name . " just signed up:" . "\n\n" ."
   User Name:".$_POST['username']. "\n\n"."User Type:".$_POST['usertype'];

   /* $message2 = "Here is a copy of your message " . $item . "\n\n" . $_POST['amount'];*/
    $message2= "Thank you for Signing up." . "\n\n" ."We will contact you shortly."."\n\n"."BR-Solutions Team";
    

    
    $headers = "From:" . $from;
    $headers2 = "From:" . $to;
    mail($to,$subject,$message,$headers);
    mail($from,$subject2,$message2,$headers2); // sends a copy of the message to the sender
    echo "Thank you " . $name . ", we will contact you shortly.";
    // You can also use header('Location: thank_you.php'); to redirect to another page.
    // You cannot use header and echo together. It's one or the other.
    }
?>   
<!--//save data-->