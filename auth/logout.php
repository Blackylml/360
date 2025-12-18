<?php
require_once '../config/database.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

$auth->logout();

header('Location: login.php?message=logged_out');
exit;
?>