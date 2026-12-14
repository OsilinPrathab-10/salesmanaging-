<?php

/**
 * Hostinger Friendly Laravel Scheduler Runner
 * 
 * This script allows running the Laravel Scheduler using Hostinger's native "PHP" cron option.
 * It bypasses hPanel's strict custom CLI command validation filters.
 */

define('LARAVEL_START', microtime(true));

// Register the Composer autoloader
require __DIR__.'/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__.'/bootstrap/app.php';

// Instantiate ArgvInput to trigger the 'schedule:run' command
use Symfony\Component\Console\Input\ArgvInput;
$status = $app->handleCommand(new ArgvInput(['artisan', 'schedule:run']));

exit($status);
