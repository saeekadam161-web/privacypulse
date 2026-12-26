<?php
// Database settings. The defaults match a fresh XAMPP install.
// Set DB_DRIVER to 'sqlite' to run without MySQL.
define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql');
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'privacypulse');
define('DB_USER', 'root');
define('DB_PASS', '');
