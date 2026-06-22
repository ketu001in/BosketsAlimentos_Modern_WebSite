<?php
require_once __DIR__ . '/includes/bootstrap.php';
session_destroy();
session_start();
flash('info', 'You have been signed out.');
redirect('index.php');
