<?php
/**
 * SIMBIM - Sistem Informasi Bimbingan
 * Application Entry Point
 * 
 * All requests are routed through this file
 */

// Define base path
define('BASE_PATH', dirname(__DIR__));

// Load configuration FIRST (before session_start to apply session settings)
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';

// Start session AFTER session ini settings are configured
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load core classes (using paths from config)
require_once CORE_PATH . '/Model.php';
require_once CORE_PATH . '/Controller.php';
require_once CORE_PATH . '/Router.php';

// Load helpers
require_once HELPER_PATH . '/Session.php';
require_once HELPER_PATH . '/Security.php';
require_once HELPER_PATH . '/Validator.php';

// Initialize router
$router = new Router();