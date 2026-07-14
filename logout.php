<?php
require __DIR__ . '/app/db.php';
require __DIR__ . '/app/auth.php';

logout();
header('Location: index.php');
exit;
