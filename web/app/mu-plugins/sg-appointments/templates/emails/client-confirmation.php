<?php

use StudioGlimlach\Appointments\Mailer;

defined('ABSPATH') || exit;
?>
<h1 style="margin:0 0 16px;font-family:Georgia,'Times New Roman',serif;font-size:26px;font-weight:normal;color:#000;">Je shoot staat gepland</h1>
<p style="margin:0 0 20px;">Hoi <?php echo esc_html(strtok($appointment->name, ' ')); ?>, leuk dat we elkaar gaan zien! Je <?php echo esc_html(Mailer::shootName($appointment->shoot_type)); ?> is ingepland op:</p>

<p style="margin:0 0 20px;padding:16px 20px;background:#F2E9DE;border-left:3px solid #D6927B;border-radius:4px;font-family:Georgia,'Times New Roman',serif;font-size:20px;color:#000;">
    <?php echo esc_html(ucfirst(Mailer::formatDateTime($appointment->scheduled_at))); ?>
</p>

<?php if ($personalMessage !== '') : ?>
    <p style="margin:0 0 20px;"><?php echo nl2br(esc_html($personalMessage)); ?></p>
<?php endif; ?>

<p style="margin:0;">Komt de datum toch niet uit of heb je nog vragen? Beantwoord dan deze mail, dan zoeken we samen naar een oplossing.</p>
<p style="margin:16px 0 0;">Tot snel!<br><?php echo esc_html(Mailer::siteName()); ?></p>
