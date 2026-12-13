<?php
require_once __DIR__ . '/../php/config.php';
// Session started by config.php
session_destroy();
header('Location: login.php');
exit;
