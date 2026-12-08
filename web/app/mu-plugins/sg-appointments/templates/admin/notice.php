<?php

defined('ABSPATH') || exit;

if (! $notice) {
    return;
}

[$type, $message] = $notice;
?>
<div class="notice notice-<?php echo esc_attr($type); ?> is-dismissible"><p><?php echo esc_html($message); ?></p></div>
