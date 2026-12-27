<?php
require __DIR__ . '/../core/bootstrap.php';

Auth::logout();
header('Location: ' . url('auth/login.php'));
exit;
