<?php

namespace StudioGlimlach\Appointments\Admin;

use StudioGlimlach\Appointments\Mailer;
use StudioGlimlach\Appointments\Repository;
use StudioGlimlach\Appointments\Settings;
use StudioGlimlach\Appointments\Smtp;
use StudioGlimlach\Appointments\Status;

use const StudioGlimlach\Appointments\PLUGIN_DIR;

final class Admin
{
    public const SLUG = 'sg-appointments';
    public const SETTINGS_SLUG = 'sg-appointments-settings';
    public const CAPABILITY = 'edit_pages';

    private const NOTICES = [
        'saved' => ['success', 'Aanvraag opgeslagen.'],
        'saved_mailed' => ['success', 'Aanvraag opgeslagen en bevestiging verstuurd naar de klant.'],
        'mail_failed' => ['error', 'Aanvraag opgeslagen, maar de bevestigingsmail kon niet worden verstuurd. Controleer de SMTP-instellingen.'],
        'mail_needs_date' => ['warning', 'Aanvraag opgeslagen. Er is geen bevestiging verstuurd omdat er nog geen datum en tijd is ingevuld.'],
        'deleted' => ['success', 'Aanvraag verwijderd.'],
        'bulk_deleted' => ['success', 'Aanvragen verwijderd.'],
        'bulk_status' => ['success', 'Status bijgewerkt.'],
        'settings_saved' => ['success', 'Instellingen opgeslagen.'],
        'test_sent' => ['success', 'Testmail verstuurd. Check je inbox.'],
        'test_failed' => ['error', 'Testmail versturen mislukt. Zie de foutmelding hieronder.'],
    ];

    private static ?string $listHook = null;

    public static function boot(): void
    {
        add_action('admin_menu', [self::class, 'registerMenu']);
        add_action('admin_post_sg_appointment_update', [self::class, 'handleUpdate']);
        add_action('admin_post_sg_appointment_delete', [self::class, 'handleDelete']);
        add_action('admin_post_sg_appointments_settings', [self::class, 'handleSettings']);
        add_action('admin_post_sg_appointments_test_mail', [self::class, 'handleTestMail']);
        add_action('admin_head', [self::class, 'styles']);
    }

    public static function detailUrl(int $id): string
    {
        return admin_url('admin.php?page=' . self::SLUG . '&action=view&id=' . $id);
    }

    public static function registerMenu(): void
    {
        $new = Repository::countByStatus()[Status::NEW] ?? 0;
        $badge = $new ? sprintf(' <span class="awaiting-mod count-%1$d"><span class="pending-count">%1$d</span></span>', $new) : '';

        self::$listHook = add_menu_page(
            'Aanvragen',
            'Aanvragen' . $badge,
            self::CAPABILITY,
            self::SLUG,
            [self::class, 'renderMain'],
            'dashicons-calendar-alt',
            26,
        );

        add_submenu_page(self::SLUG, 'Aanvragen', 'Alle aanvragen', self::CAPABILITY, self::SLUG, [self::class, 'renderMain']);
        add_submenu_page(self::SLUG, 'Instellingen aanvragen', 'Instellingen', 'manage_options', self::SETTINGS_SLUG, [self::class, 'renderSettings']);

        add_action('load-' . self::$listHook, [self::class, 'handleBulkActions']);
    }

    public static function renderMain(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if (($_GET['action'] ?? '') === 'view' && $id) {
            $appointment = Repository::find($id);
            if (! $appointment) {
                wp_die('Deze aanvraag bestaat niet (meer).');
            }

            self::view('detail', ['appointment' => $appointment, 'notice' => self::notice()]);

            return;
        }

        require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
        require_once __DIR__ . '/ListTable.php';

        $table = new ListTable();
        $table->prepare_items();

        self::view('list', ['table' => $table, 'notice' => self::notice()]);
    }

    public static function renderSettings(): void
    {
        self::view('settings', [
            'settings' => Settings::all(),
            'smtp' => Smtp::config(),
            'lastError' => get_option('sg_appointments_last_mail_error'),
            'notice' => self::notice(),
        ]);
    }

    public static function handleBulkActions(): void
    {
        $action = $_REQUEST['action'] ?? '-1';
        if ($action === '-1') {
            $action = $_REQUEST['action2'] ?? '-1';
        }

        $ids = array_map('intval', (array) ($_REQUEST['appointment'] ?? []));
        if ($action === '-1' || $action === 'view' || ! $ids) {
            return;
        }

        check_admin_referer('bulk-appointments');

        if ($action === 'delete') {
            Repository::delete($ids);
            self::redirect(self::listUrl(), 'bulk_deleted');
        }

        if (str_starts_with($action, 'status_')) {
            Repository::setStatus($ids, substr($action, 7));
            self::redirect(self::listUrl(), 'bulk_status');
        }
    }

    public static function handleUpdate(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        self::authorize("sg_appointment_update_{$id}");

        $appointment = Repository::find($id);
        if (! $appointment) {
            wp_die('Deze aanvraag bestaat niet (meer).');
        }

        $status = sanitize_key($_POST['status'] ?? '');
        $scheduledAt = self::parseScheduled((string) ($_POST['scheduled_date'] ?? ''), (string) ($_POST['scheduled_time'] ?? ''));

        Repository::update($id, [
            'status' => Status::isValid($status) ? $status : $appointment->status,
            'scheduled_at' => $scheduledAt,
            'admin_notes' => sanitize_textarea_field(wp_unslash($_POST['admin_notes'] ?? '')),
        ]);

        $notice = 'saved';

        if (! empty($_POST['send_confirmation'])) {
            $updated = Repository::find($id);

            if (! $updated->scheduled_at) {
                $notice = 'mail_needs_date';
            } elseif (Mailer::sendConfirmation($updated, sanitize_textarea_field(wp_unslash($_POST['confirmation_message'] ?? '')))) {
                Repository::update($id, ['confirmation_sent_at_gmt' => current_time('mysql', true)]);
                $notice = 'saved_mailed';
            } else {
                $notice = 'mail_failed';
            }
        }

        self::redirect(self::detailUrl($id), $notice);
    }

    public static function handleDelete(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        self::authorize("sg_appointment_delete_{$id}");

        Repository::delete([$id]);
        self::redirect(self::listUrl(), 'deleted');
    }

    public static function handleSettings(): void
    {
        self::authorize('sg_appointments_settings', 'manage_options');

        Settings::save(wp_unslash($_POST['settings'] ?? []));
        self::redirect(self::settingsUrl(), 'settings_saved');
    }

    public static function handleTestMail(): void
    {
        self::authorize('sg_appointments_test_mail', 'manage_options');

        $to = sanitize_email(wp_unslash($_POST['test_to'] ?? ''));
        $sent = is_email($to) && Mailer::sendTest($to);

        if ($sent) {
            delete_option('sg_appointments_last_mail_error');
        }

        self::redirect(self::settingsUrl(), $sent ? 'test_sent' : 'test_failed');
    }

    public static function styles(): void
    {
        $screen = get_current_screen();
        if (! $screen || ! str_contains((string) $screen->id, self::SLUG)) {
            return;
        }

        echo '<style>' . file_get_contents(PLUGIN_DIR . '/templates/admin/admin.css') . '</style>';
    }

    public static function listUrl(): string
    {
        return admin_url('admin.php?page=' . self::SLUG);
    }

    private static function settingsUrl(): string
    {
        return admin_url('admin.php?page=' . self::SETTINGS_SLUG);
    }

    private static function parseScheduled(string $date, string $time): ?string
    {
        $date = trim($date);
        if ($date === '') {
            return null;
        }

        $time = trim($time) ?: '00:00';
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', "{$date} {$time}");

        return $parsed ? $parsed->format('Y-m-d H:i:s') : null;
    }

    private static function authorize(string $nonceAction, string $capability = self::CAPABILITY): void
    {
        if (! current_user_can($capability)) {
            wp_die('Je hebt geen toegang tot deze pagina.', 403);
        }

        check_admin_referer($nonceAction);
    }

    private static function redirect(string $url, string $notice): never
    {
        wp_safe_redirect(add_query_arg('sg_notice', $notice, $url));
        exit;
    }

    private static function notice(): ?array
    {
        return self::NOTICES[sanitize_key($_GET['sg_notice'] ?? '')] ?? null;
    }

    private static function view(string $template, array $vars): void
    {
        extract($vars, EXTR_SKIP);
        include PLUGIN_DIR . "/templates/admin/{$template}.php";
    }
}
