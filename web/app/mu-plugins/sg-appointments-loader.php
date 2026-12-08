<?php

/**
 * Plugin Name: Studio Glimlach Afspraken (loader)
 * Description: Loads sg-appointments on installs without the Bedrock autoloader.
 */

defined('ABSPATH') || exit;

if (! class_exists(\Roots\Bedrock\Autoloader::class)) {
    require_once __DIR__ . '/sg-appointments/sg-appointments.php';
}
