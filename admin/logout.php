<?php
require_once __DIR__ . '/includes/admin-auth.php';
admin_logout_user();
header('Location: ../index.php');
exit;
