<?php

require __DIR__ . '/includes/bootstrap.php';

$_SESSION = [];
session_destroy();

redirectTo('login.php');
