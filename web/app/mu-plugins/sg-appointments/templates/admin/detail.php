<?php

use StudioGlimlach\Appointments\Admin\Admin;
use StudioGlimlach\Appointments\Mailer;
use StudioGlimlach\Appointments\Status;

defined('ABSPATH') || exit;

$id = $appointment->id;
$scheduledDate = $appointment->scheduled_at ? substr($appointment->scheduled_at, 0, 10) : '';
$scheduledTime = $appointment->scheduled_at ? substr($appointment->scheduled_at, 11, 5) : '';
$receivedAt = strtotime($appointment->created_at_gmt . ' UTC');
$deleteUrl = wp_nonce_url(admin_url('admin-post.php?action=sg_appointment_delete&id=' . $id), "sg_appointment_delete_{$id}");
?>
<div class="wrap sg-detail">
    <a href="<?php echo esc_url(Admin::listUrl()); ?>" class="sg-back">&larr; Alle aanvragen</a>
    <h1 class="wp-heading-inline"><?php echo esc_html($appointment->name); ?></h1>
    <span class="sg-status sg-status--<?php echo esc_attr($appointment->status); ?>"><?php echo esc_html(Status::label($appointment->status)); ?></span>
    <hr class="wp-header-end">

    <?php include __DIR__ . '/notice.php'; ?>

    <div class="sg-grid">
        <div class="sg-card">
            <h2>Aanvraag</h2>
            <dl class="sg-fields">
                <dt>Type shoot</dt>
                <dd><?php echo esc_html($appointment->shoot_type); ?></dd>

                <dt>Voorkeur</dt>
                <dd>
                    <ol class="sg-dates">
                        <?php foreach ($appointment->preferred_dates as $date) : ?>
                            <li><?php echo esc_html(Mailer::formatDate($date)); ?></li>
                        <?php endforeach; ?>
                    </ol>
                </dd>

                <dt>E-mail</dt>
                <dd><a href="mailto:<?php echo esc_attr($appointment->email); ?>"><?php echo esc_html($appointment->email); ?></a></dd>

                <dt>Telefoon</dt>
                <dd>
                    <?php if ($appointment->phone) : ?>
                        <a href="tel:<?php echo esc_attr(preg_replace('/[^\d+]/', '', $appointment->phone)); ?>"><?php echo esc_html($appointment->phone); ?></a>
                    <?php else : ?>
                        <span class="sg-muted">Niet opgegeven</span>
                    <?php endif; ?>
                </dd>

                <dt>Kortingscode</dt>
                <dd><?php echo ! empty($appointment->discount_code) ? '<code>' . esc_html($appointment->discount_code) . '</code>' : '<span class="sg-muted">Geen</span>'; ?></dd>

                <dt>Bericht</dt>
                <dd><?php echo $appointment->message ? nl2br(esc_html($appointment->message)) : '<span class="sg-muted">Geen bericht</span>'; ?></dd>

                <dt>Ontvangen</dt>
                <dd><?php echo esc_html(wp_date('l j F Y \o\m H:i', $receivedAt)); ?></dd>

                <?php if ($appointment->confirmation_sent_at_gmt) : ?>
                    <dt>Bevestiging verstuurd</dt>
                    <dd><?php echo esc_html(wp_date('l j F Y \o\m H:i', strtotime($appointment->confirmation_sent_at_gmt . ' UTC'))); ?></dd>
                <?php endif; ?>
            </dl>
        </div>

        <form class="sg-card" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <h2>Afhandeling</h2>
            <input type="hidden" name="action" value="sg_appointment_update">
            <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>">
            <?php wp_nonce_field("sg_appointment_update_{$id}"); ?>

            <p>
                <label for="sg-status"><strong>Status</strong></label><br>
                <select id="sg-status" name="status">
                    <?php foreach (Status::labels() as $value => $label) : ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected($appointment->status, $value); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p class="sg-inline">
                <span>
                    <label for="sg-date"><strong>Datum shoot</strong></label><br>
                    <input type="date" id="sg-date" name="scheduled_date" value="<?php echo esc_attr($scheduledDate); ?>" list="sg-preferred">
                    <datalist id="sg-preferred">
                        <?php foreach ($appointment->preferred_dates as $date) : ?>
                            <option value="<?php echo esc_attr(strlen($date) === 7 ? $date . '-01' : $date); ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </span>
                <span>
                    <label for="sg-time"><strong>Tijd</strong></label><br>
                    <input type="time" id="sg-time" name="scheduled_time" value="<?php echo esc_attr($scheduledTime); ?>" step="900">
                </span>
            </p>
            <?php if ($appointment->preferred_dates) : ?>
                <p class="sg-muted sg-pick">
                    <?php echo count($appointment->preferred_dates) === 1 && strlen($appointment->preferred_dates[0]) === 7 ? 'Naar de voorkeursmaand:' : 'Kies een voorkeursdatum:'; ?>
                    <?php foreach ($appointment->preferred_dates as $date) : ?>
                        <?php $isMonth = strlen($date) === 7; ?>
                        <button type="button" class="button-link" data-sg-date="<?php echo esc_attr($isMonth ? $date . '-01' : $date); ?>"><?php echo esc_html($isMonth ? Mailer::formatDate($date) : wp_date('j M', strtotime($date . ' 12:00:00'))); ?></button>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>

            <p>
                <label for="sg-notes"><strong>Interne notities</strong></label><br>
                <textarea id="sg-notes" name="admin_notes" rows="5" class="large-text"><?php echo esc_textarea($appointment->admin_notes); ?></textarea>
            </p>

            <fieldset class="sg-confirm">
                <label>
                    <input type="checkbox" name="send_confirmation" value="1" id="sg-send-confirmation">
                    Stuur bevestiging met datum en tijd naar <?php echo esc_html($appointment->email); ?>
                </label>
                <div class="sg-confirm-message" hidden>
                    <label for="sg-confirmation-message">Persoonlijk bericht (optioneel)</label>
                    <textarea id="sg-confirmation-message" name="confirmation_message" rows="4" class="large-text" placeholder="Bijvoorbeeld: neem gerust een extra setje kleding mee."></textarea>
                </div>
            </fieldset>

            <p class="sg-actions">
                <?php submit_button('Opslaan', 'primary', 'submit', false); ?>
                <a href="<?php echo esc_url($deleteUrl); ?>" class="sg-delete" onclick="return confirm('Deze aanvraag definitief verwijderen?')">Verwijderen</a>
            </p>
        </form>
    </div>
</div>
<script>
    (() => {
        const checkbox = document.getElementById('sg-send-confirmation');
        const message = document.querySelector('.sg-confirm-message');
        const status = document.getElementById('sg-status');
        checkbox.addEventListener('change', () => {
            message.hidden = !checkbox.checked;
            if (checkbox.checked && status.value !== 'booked') status.value = 'booked';
        });
        document.querySelectorAll('[data-sg-date]').forEach((button) => {
            button.addEventListener('click', () => { document.getElementById('sg-date').value = button.dataset.sgDate; });
        });
    })();
</script>
