<?php

use StudioGlimlach\Appointments\Admin\Admin;

defined('ABSPATH') || exit;
?>
<div class="wrap">
    <h1 class="wp-heading-inline">Aanvragen</h1>
    <hr class="wp-header-end">

    <?php include __DIR__ . '/notice.php'; ?>

    <?php $table->views(); ?>

    <form method="get">
        <input type="hidden" name="page" value="<?php echo esc_attr(Admin::SLUG); ?>">
        <?php if (! empty($_GET['status'])) : ?>
            <input type="hidden" name="status" value="<?php echo esc_attr(sanitize_key($_GET['status'])); ?>">
        <?php endif; ?>
        <?php $table->search_box('Zoeken', 'sg-appointments'); ?>
        <?php $table->display(); ?>
    </form>
</div>
