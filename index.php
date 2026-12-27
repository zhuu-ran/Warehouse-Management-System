<?php
require __DIR__ . '/core/bootstrap.php';

redirect(Auth::check() ? 'pages/dashboard.php' : 'auth/login.php');
