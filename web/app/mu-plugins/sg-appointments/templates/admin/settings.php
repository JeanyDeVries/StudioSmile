<?php

defined('ABSPATH') || exit;

$smtpRows = [
    'Server' => $smtp['host'] ? "{$smtp['host']}:{$smtp['port']}" : null,
    'Versleuteling' => strtoupper($smtp['encryption']),
    'Gebruiker' => $smtp['username'] ?: 'Geen authenticatie',
    'Wachtwoord' => $smtp['password'] !== '' ? 'Ingesteld' : 'Niet ingesteld',
    'Afzender' => $smtp['from_address'] ? trim("{$smtp['from_name']} <{$smtp['from_address']}>") : 'Niet ingesteld (WordPress-standaard)',
];
?>
<div class="wrap">
    <h1>Instellingen aanvragen</h1>

    <?php include __DIR__ . '/notice.php'; ?>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="sg_appointments_settings">
        <?php wp_nonce_field('sg_appointments_settings'); ?>

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="sg-notify">Meldingen naar</label></th>
                <td>
                    <input type="text" id="sg-notify" name="settings[notify_email]" class="regular-text" value="<?php echo esc_attr($settings['notify_email']); ?>">
                    <p class="description">Nieuwe aanvragen worden naar dit adres gemaild. Meerdere adressen scheiden met een komma.</p>
                </td>
            </tr>
            <tr>
                <th scope="row">Ontvangstbevestiging</th>
                <td>
                    <label>
                        <input type="checkbox" name="settings[send_client_receipt]" value="1" <?php checked($settings['send_client_receipt']); ?>>
                        Stuur de klant direct een mail dat de aanvraag is ontvangen
                    </label>
                </td>
            </tr>
        </table>

        <?php submit_button('Instellingen opslaan'); ?>
    </form>

    <hr>

    <h2>E-mail (SMTP)</h2>
    <?php if (! $smtp['host']) : ?>
        <div class="notice notice-warning inline">
            <p>SMTP is niet ingesteld. Mails gaan via de standaard PHP-mailfunctie en komen vaak in spam of helemaal niet aan. Vul <code>SMTP_HOST</code> en de andere SMTP-variabelen in de omgeving (<code>.env</code>) in.</p>
        </div>
    <?php endif; ?>

    <table class="widefat striped sg-smtp-table">
        <tbody>
            <?php foreach ($smtpRows as $label => $value) : ?>
                <tr>
                    <th scope="row"><?php echo esc_html($label); ?></th>
                    <td><?php echo $value === null ? '<span class="sg-muted">Niet ingesteld</span>' : esc_html($value); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p class="description">Deze waarden komen uit de omgevingsvariabelen <code>SMTP_HOST</code>, <code>SMTP_PORT</code>, <code>SMTP_USERNAME</code>, <code>SMTP_PASSWORD</code>, <code>SMTP_ENCRYPTION</code>, <code>MAIL_FROM_ADDRESS</code> en <code>MAIL_FROM_NAME</code>.</p>

    <?php if ($lastError) : ?>
        <div class="notice notice-error inline">
            <p>
                <strong>Laatste fout (<?php echo esc_html(wp_date('j F Y H:i', $lastError['time'])); ?>, naar <?php echo esc_html($lastError['to']); ?>):</strong><br>
                <?php echo esc_html($lastError['message']); ?>
            </p>
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="sg-test-mail">
        <input type="hidden" name="action" value="sg_appointments_test_mail">
        <?php wp_nonce_field('sg_appointments_test_mail'); ?>
        <label for="sg-test-to"><strong>Testmail versturen naar</strong></label><br>
        <input type="email" id="sg-test-to" name="test_to" class="regular-text" value="<?php echo esc_attr(wp_get_current_user()->user_email); ?>" required>
        <?php submit_button('Verstuur testmail', 'secondary', 'submit', false); ?>
    </form>
</div>
