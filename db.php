<?php
$conn = mysqli_connect("localhost", "root", "", "library_system");

if(!$conn){
    die("Connection failed: " . mysqli_connect_error());
}
?>