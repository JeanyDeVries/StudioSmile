<?php

namespace StudioGlimlach\Appointments;

final class Repository
{
    private const SORTABLE = ['created_at_gmt', 'scheduled_at', 'name', 'status'];

    public static function create(array $data): ?int
    {
        global $wpdb;

        $now = current_time('mysql', true);
        $inserted = $wpdb->insert(Schema::table(), [
            'status' => Status::NEW,
            'shoot_type' => $data['shoot_type'],
            'preferred_dates' => wp_json_encode(array_values($data['preferred_dates'])),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'discount_code' => $data['discount_code'],
            'message' => $data['message'],
            'admin_notes' => '',
            'created_at_gmt' => $now,
            'updated_at_gmt' => $now,
        ]);

        return $inserted ? (int) $wpdb->insert_id : null;
    }

    public static function find(int $id): ?object
    {
        global $wpdb;

        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . Schema::table() . ' WHERE id = %d', $id));

        return $row ? self::hydrate($row) : null;
    }

    public static function update(int $id, array $fields): bool
    {
        global $wpdb;

        if (isset($fields['preferred_dates']) && is_array($fields['preferred_dates'])) {
            $fields['preferred_dates'] = wp_json_encode(array_values($fields['preferred_dates']));
        }

        $fields['updated_at_gmt'] = current_time('mysql', true);

        return $wpdb->update(Schema::table(), $fields, ['id' => $id]) !== false;
    }

    public static function delete(array $ids): int
    {
        global $wpdb;

        $ids = array_filter(array_map('intval', $ids));
        if (! $ids) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        return (int) $wpdb->query($wpdb->prepare('DELETE FROM ' . Schema::table() . " WHERE id IN ({$placeholders})", ...$ids));
    }

    public static function setStatus(array $ids, string $status): int
    {
        global $wpdb;

        $ids = array_filter(array_map('intval', $ids));
        if (! $ids || ! Status::isValid($status)) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        return (int) $wpdb->query($wpdb->prepare(
            'UPDATE ' . Schema::table() . " SET status = %s, updated_at_gmt = %s WHERE id IN ({$placeholders})",
            $status,
            current_time('mysql', true),
            ...$ids,
        ));
    }

    public static function paginate(array $args): array
    {
        global $wpdb;

        $table = Schema::table();
        $where = ['1=1'];
        $params = [];

        if (! empty($args['status']) && Status::isValid($args['status'])) {
            $where[] = 'status = %s';
            $params[] = $args['status'];
        }

        if (! empty($args['search'])) {
            $like = '%' . $wpdb->esc_like($args['search']) . '%';
            $where[] = '(name LIKE %s OR email LIKE %s OR phone LIKE %s OR message LIKE %s)';
            array_push($params, $like, $like, $like, $like);
        }

        $orderby = in_array($args['orderby'] ?? '', self::SORTABLE, true) ? $args['orderby'] : 'created_at_gmt';
        $order = strtoupper($args['order'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
        $perPage = max(1, (int) ($args['per_page'] ?? 20));
        $offset = max(0, ((int) ($args['page'] ?? 1) - 1) * $perPage);
        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM {$table} WHERE {$whereSql}";
        $total = (int) $wpdb->get_var($params ? $wpdb->prepare($countSql, ...$params) : $countSql);

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE {$whereSql} ORDER BY {$orderby} {$order}, id DESC LIMIT %d OFFSET %d",
            ...[...$params, $perPage, $offset],
        ));

        return [array_map([self::class, 'hydrate'], $rows), $total];
    }

    public static function countByStatus(): array
    {
        global $wpdb;

        $counts = array_fill_keys(array_keys(Status::labels()), 0);
        foreach ($wpdb->get_results('SELECT status, COUNT(*) AS total FROM ' . Schema::table() . ' GROUP BY status') as $row) {
            $counts[$row->status] = (int) $row->total;
        }

        return $counts;
    }

    private static function hydrate(object $row): object
    {
        $row->id = (int) $row->id;
        $row->preferred_dates = json_decode($row->preferred_dates ?: '[]', true) ?: [];

        return $row;
    }
}
