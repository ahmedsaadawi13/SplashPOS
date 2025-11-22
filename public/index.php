<?php
// FILE: /public/index.php

/**
 * SplashPOS Entry Point
 * This file handles all incoming requests
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';

// Load core classes
require_once APP_PATH . '/core/Database.php';
require_once APP_PATH . '/core/Model.php';
require_once APP_PATH . '/core/Controller.php';
require_once APP_PATH . '/core/View.php';
require_once APP_PATH . '/core/Router.php';

// Load helpers
require_once APP_PATH . '/helpers/functions.php';

// Initialize router
$router = new Router();
