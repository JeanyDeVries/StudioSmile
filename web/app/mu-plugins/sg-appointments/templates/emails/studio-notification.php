<?php defined('ABSPATH') || exit; ?>
<h1 style="margin:0 0 8px;font-family:Georgia,'Times New Roman',serif;font-size:26px;font-weight:normal;color:#000;">Nieuwe shootaanvraag</h1>
<p style="margin:0;"><?php echo esc_html($appointment->name); ?> wil graag een <?php echo esc_html(\StudioGlimlach\Appointments\Mailer::shootName($appointment->shoot_type)); ?> plannen.</p>

<?php $includeContact = true;
include __DIR__ . '/summary.php'; ?>

<p style="margin:0 0 24px;">
    <a href="<?php echo esc_url($adminUrl); ?>" style="display:inline-block;background:#000;color:#fff;text-decoration:none;padding:12px 22px;border-radius:999px;font-size:14px;">Bekijk aanvraag</a>
</p>
<p style="margin:0;font-size:13px;color:#7a716a;">Beantwoord deze mail om direct te reageren aan <?php echo esc_html($appointment->email); ?>.</p>
