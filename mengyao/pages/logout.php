<?php
session_start();

$_SESSION = [];

session_destroy();

header("Location: /swap_proj/mengyao/pages/login.php");
exit;
?>
