<?php
include "db.php";

if(isset($_POST['reset'])){

$email = $_POST['email'];
$new_password = $_POST['new_password'];

$query = mysqli_query($conn,"UPDATE students SET id='$new_password' WHERE email='$email'");

if(mysqli_affected_rows($conn) > 0){
$msg = "Password Updated Successfully!";
}
else{
$msg = "Email Not Found!";
}

}
?>

<!DOCTYPE html>
<html>
<head>
<title>Reset Password</title>
</head>
<body>

<h2>Reset Student Password</h2>

<?php if(isset($msg)) echo "<p style='color:green;'>$msg</p>"; ?>

<form method="post">

<input type="email" name="email" placeholder="Enter your email" required>
<br><br>

<input type="password" name="new_password" placeholder="Enter new password" required>
<br><br>

<button type="submit" name="reset">Reset Password</button>

</form>

</body>
</html>