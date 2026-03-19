<?php
session_start();
include "db.php";

if(isset($_POST['login'])){

$email = $_POST['email'];
$password = $_POST['password'];

# ADMIN LOGIN (users table)
$query = "SELECT * FROM users WHERE email='$email' AND password='$password'";
$result = mysqli_query($conn,$query);

if(mysqli_num_rows($result) == 1){
    $row = mysqli_fetch_assoc($result);
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['role'] = $row['role'];
    if($row['role'] == 'admin'){
        header("Location: admin_dashboard.php");
        exit();
    }
}

# STUDENT LOGIN (students table)
$student_query = mysqli_query($conn,
    "SELECT * FROM students WHERE email='$email' AND nic='$password'");

if(mysqli_num_rows($student_query) == 1){
    $row = mysqli_fetch_assoc($student_query);
    $_SESSION['user_id'] = $row['id'];
    $_SESSION['role'] = "student";
    header("Location: student_dashboard.php");
    exit();
} else {
    $error = "Invalid Email or Password!";
}

}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Library Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="log.css">
</head>
<body>

<div class="container">

    <!-- LEFT: STUDENT -->
    <div class="left">
        <h2>🎓 Student Login</h2>

        <?php if(isset($error)) echo "<p style='color:red;'>⚠️ $error</p>"; ?>

        <form method="post" autocomplete="off">
            <input type="email" name="email" placeholder="Enter your email" required autocomplete="off">
            <input type="password" name="password" placeholder="Enter your NIC Number" required autocomplete="new-password">
            <button type="submit" name="login">Sign In →</button>
            <br><br>
            <a href="forgot_password.php">Forgot Password?</a>
        </form>
    </div>

    <!-- RIGHT: ADMIN -->
    <div class="right">
        <h2>🛡️ Admin Login</h2>

        <form method="post" autocomplete="off">
            <input type="email" name="email" placeholder="Enter admin email" required autocomplete="off">
            <input type="password" name="password" placeholder="Enter password" required autocomplete="new-password">
            <button type="submit" name="login">Sign In →</button>
        </form>
    </div>

</div>

</body>
</html>