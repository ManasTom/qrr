<?php
session_start();
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
if ($username === 'admin' && $password === '1234') {
  $_SESSION['loggedin'] = true;
  header("Location: panell.php");
} else {
  echo "Invalid credentials.";
}
?>
