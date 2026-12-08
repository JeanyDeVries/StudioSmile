<?php

/**
 * Plugin Name: Studio Glimlach Afspraken
 * Description: Shootaanvragen opslaan, beheren en mailen, inclusief SMTP-configuratie via .env.
 * Version: 1.0.0
 * Author: ZekerZichtbaar
 */

namespace StudioGlimlach\Appointments;

defined('ABSPATH') || exit;

const DB_VERSION = '2';
const PLUGIN_DIR = __DIR__;

require_once __DIR__ . '/src/Status.php';
require_once __DIR__ . '/src/Schema.php';
require_once __DIR__ . '/src/Repository.php';
require_once __DIR__ . '/src/Settings.php';
require_once __DIR__ . '/src/Smtp.php';
require_once __DIR__ . '/src/Mailer.php';
require_once __DIR__ . '/src/RestController.php';
require_once __DIR__ . '/src/Admin/Admin.php';

Schema::boot();
Smtp::boot();
Mailer::boot();
RestController::boot();
Admin\Admin::boot();
