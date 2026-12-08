<?php

namespace StudioGlimlach\Appointments;

final class Schema
{
    private const VERSION_OPTION = 'sg_appointments_db_version';

    public static function boot(): void
    {
        add_action('init', [self::class, 'maybeUpgrade'], 1);
    }

    public static function table(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'sg_appointments';
    }

    public static function maybeUpgrade(): void
    {
        if (get_option(self::VERSION_OPTION) === DB_VERSION) {
            return;
        }

        self::createTable();
        self::importLegacyPosts();
        update_option(self::VERSION_OPTION, DB_VERSION, true);
    }

    private static function createTable(): void
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table = self::table();
        $charset = $wpdb->get_charset_collate();

        dbDelta("CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            status varchar(20) NOT NULL DEFAULT 'new',
            shoot_type varchar(100) NOT NULL DEFAULT '',
            preferred_dates text NOT NULL,
            name varchar(190) NOT NULL DEFAULT '',
            email varchar(190) NOT NULL DEFAULT '',
            phone varchar(50) NOT NULL DEFAULT '',
            discount_code varchar(50) NOT NULL DEFAULT '',
            message text NOT NULL,
            scheduled_at datetime DEFAULT NULL,
            admin_notes text NOT NULL,
            confirmation_sent_at_gmt datetime DEFAULT NULL,
            legacy_post_id bigint(20) unsigned DEFAULT NULL,
            created_at_gmt datetime NOT NULL,
            updated_at_gmt datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY created_at_gmt (created_at_gmt),
            UNIQUE KEY legacy_post_id (legacy_post_id)
        ) {$charset};");
    }

    private static function importLegacyPosts(): void
    {
        global $wpdb;

        $table = self::table();
        $posts = $wpdb->get_results(
            "SELECT p.ID, p.post_date_gmt, p.post_date
             FROM {$wpdb->posts} p
             LEFT JOIN {$table} a ON a.legacy_post_id = p.ID
             WHERE p.post_type = 'sg_appointment'
               AND p.post_status NOT IN ('trash', 'auto-draft')
               AND a.id IS NULL",
        );

        foreach ($posts as $post) {
            $meta = static fn(string $key): string => (string) get_post_meta($post->ID, $key, true);
            $createdAt = $post->post_date_gmt !== '0000-00-00 00:00:00'
                ? $post->post_date_gmt
                : get_gmt_from_date($post->post_date);

            $wpdb->insert($table, [
                'status' => Status::NEW,
                'shoot_type' => RestController::typeLabelFromId($meta('type')),
                'preferred_dates' => wp_json_encode(array_values(array_filter(array_map('trim', explode(',', $meta('date')))))),
                'name' => $meta('name'),
                'email' => $meta('email'),
                'phone' => $meta('phone'),
                'message' => $meta('note'),
                'admin_notes' => '',
                'legacy_post_id' => (int) $post->ID,
                'created_at_gmt' => $createdAt,
                'updated_at_gmt' => $createdAt,
            ]);
        }
    }
}
