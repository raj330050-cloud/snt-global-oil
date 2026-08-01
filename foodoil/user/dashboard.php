<?php
require_once "../config/config.php";
require_once "../config/session.php";
require_once "../config/auth.php";

requireLogin();

// Redirect to User Billing page
header("Location: billing.php");
exit();
