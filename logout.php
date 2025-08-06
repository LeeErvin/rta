<?php
require_once __DIR__ . "/includes/auth.php";
logoutUser();
session_start();
session_unset();
session_destroy();
header("Location: /");
exit;