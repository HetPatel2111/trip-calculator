<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "trip_calculator");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
