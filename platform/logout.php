<?php
require_once __DIR__ . '/../config/platform.php';
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
