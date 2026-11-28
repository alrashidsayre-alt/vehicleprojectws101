<?php
require_once 'includes/auth.php';

redirect(is_logged_in() ? BASE_URL . 'pages/dashboard.php' : BASE_URL . 'pages/login.php');