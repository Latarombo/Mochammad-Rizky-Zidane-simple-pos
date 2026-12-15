<?php

require __DIR__ . '/includes/bootstrap.php';

redirectTo(currentUser() === null ? 'login.php' : 'sales/create.php');
