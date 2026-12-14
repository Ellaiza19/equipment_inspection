<?php
require_once __DIR__ . '/includes/auth.php';
redirect(is_logged_in() ? dashboard_path() : 'login.php');
