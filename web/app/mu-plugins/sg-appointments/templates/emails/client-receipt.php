<?php defined('ABSPATH') || exit; ?>
<h1 style="margin:0 0 16px;font-family:Georgia,'Times New Roman',serif;font-size:26px;font-weight:normal;color:#000;">Dankjewel, <?php echo esc_html(strtok($appointment->name, ' ')); ?>!</h1>
<p style="margin:0 0 12px;">We hebben je aanvraag voor een <?php echo esc_html(\StudioGlimlach\Appointments\Mailer::shootName($appointment->shoot_type)); ?> goed ontvangen. Binnen 24 uur nemen we persoonlijk contact met je op om een definitieve datum vast te leggen.</p>
<p style="margin:0;">Dit is wat je hebt doorgegeven:</p>

<?php $includeContact = false;
include __DIR__ . '/summary.php'; ?>

<p style="margin:0;">Wil je iets aanpassen of heb je een vraag? Beantwoord gewoon deze mail.</p>
<p style="margin:16px 0 0;">Liefs,<br><?php echo esc_html(\StudioGlimlach\Appointments\Mailer::siteName()); ?></p>
