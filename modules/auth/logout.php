<?php
session_start();
require_once 'Auth.php';

$auth = new Auth();
$auth->logout();
?>