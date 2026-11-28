<?php
require_once '../includes/auth.php';

write_activity_log('Logout: ' . current_user_name());
logout_user();
redirect('login.php?status=loggedout');