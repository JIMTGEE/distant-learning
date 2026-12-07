<?php
require dirname(__DIR__) . '/src/bootstrap.php';
Auth::logout();
header('Location: ' . url('index.php')); exit;
