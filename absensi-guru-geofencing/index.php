<?php
require_once __DIR__ . '/includes/auth.php';
$u = current_user();
if ($u) redirect(role_home($u['role']));
redirect('/login.php');
