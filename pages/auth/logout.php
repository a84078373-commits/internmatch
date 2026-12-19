<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/core/helpers.php';

// Auth — clear session and redirect home
start_app_session();
clear_auth();
header('Location: ../../index.php');
exit;
