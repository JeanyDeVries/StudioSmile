<?php

use StudioGlimlach\Appointments\Mailer;

defined('ABSPATH') || exit;

$rows = [
    'Type shoot' => esc_html($appointment->shoot_type),
    'Voorkeursdatums' => implode('<br>', array_map(static fn(string $date): string => esc_html(Mailer::formatDate($date)), $appointment->preferred_dates)),
];

if (! empty($appointment->discount_code)) {
    $rows['Kortingscode'] = esc_html($appointment->discount_code);
}

if (! empty($includeContact)) {
    $rows['Naam'] = esc_html($appointment->name);
    $rows['E-mail'] = sprintf('<a href="mailto:%1$s" style="color:#9a4a2c;">%1$s</a>', esc_html($appointment->email));
    $rows['Telefoon'] = $appointment->phone
        ? sprintf('<a href="tel:%s" style="color:#9a4a2c;">%s</a>', esc_attr(preg_replace('/[^\d+]/', '', $appointment->phone)), esc_html($appointment->phone))
        : '<span style="color:#7a716a;">Niet opgegeven</span>';

    if ($appointment->message !== '') {
        $rows['Bericht'] = nl2br(esc_html($appointment->message));
    }
}
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eee3d6;margin:24px 0;">
    <?php foreach ($rows as $label => $value) : ?>
        <tr>
            <td valign="top" style="padding:10px 12px 10px 0;border-bottom:1px solid #eee3d6;width:140px;font-size:13px;color:#7a716a;"><?php echo esc_html($label); ?></td>
            <td valign="top" style="padding:10px 0;border-bottom:1px solid #eee3d6;"><?php echo $value; ?></td>
        </tr>
    <?php endforeach; ?>
</table>
