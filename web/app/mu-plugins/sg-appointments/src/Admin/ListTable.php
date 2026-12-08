<?php

namespace StudioGlimlach\Appointments\Admin;

use StudioGlimlach\Appointments\Mailer;
use StudioGlimlach\Appointments\Repository;
use StudioGlimlach\Appointments\Status;
use WP_List_Table;

final class ListTable extends WP_List_Table
{
    public function __construct()
    {
        parent::__construct([
            'singular' => 'appointment',
            'plural' => 'appointments',
            'ajax' => false,
        ]);
    }

    public function get_columns(): array
    {
        return [
            'cb' => '<input type="checkbox" />',
            'name' => 'Naam',
            'shoot_type' => 'Type shoot',
            'preferred_dates' => 'Voorkeursdatums',
            'status' => 'Status',
            'scheduled_at' => 'Ingepland op',
            'created_at_gmt' => 'Ontvangen',
        ];
    }

    protected function get_sortable_columns(): array
    {
        return [
            'name' => ['name', false],
            'status' => ['status', false],
            'scheduled_at' => ['scheduled_at', true],
            'created_at_gmt' => ['created_at_gmt', true],
        ];
    }

    protected function get_bulk_actions(): array
    {
        $actions = [];
        foreach (Status::labels() as $status => $label) {
            $actions["status_{$status}"] = "Markeer als: {$label}";
        }
        $actions['delete'] = 'Verwijderen';

        return $actions;
    }

    protected function get_views(): array
    {
        $counts = Repository::countByStatus();
        $current = $_GET['status'] ?? '';
        $base = Admin::listUrl();

        $views = [
            'all' => sprintf(
                '<a href="%s"%s>Alle <span class="count">(%d)</span></a>',
                esc_url($base),
                $current === '' ? ' class="current" aria-current="page"' : '',
                array_sum($counts),
            ),
        ];

        foreach (Status::labels() as $status => $label) {
            $views[$status] = sprintf(
                '<a href="%s"%s>%s <span class="count">(%d)</span></a>',
                esc_url(add_query_arg('status', $status, $base)),
                $current === $status ? ' class="current" aria-current="page"' : '',
                esc_html($label),
                $counts[$status],
            );
        }

        return $views;
    }

    public function prepare_items(): void
    {
        $perPage = $this->get_items_per_page('sg_appointments_per_page', 20);

        [$items, $total] = Repository::paginate([
            'status' => sanitize_key($_GET['status'] ?? ''),
            'search' => sanitize_text_field(wp_unslash($_GET['s'] ?? '')),
            'orderby' => sanitize_key($_GET['orderby'] ?? ''),
            'order' => sanitize_key($_GET['order'] ?? ''),
            'per_page' => $perPage,
            'page' => $this->get_pagenum(),
        ]);

        $this->items = $items;
        $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns(), 'name'];
        $this->set_pagination_args(['total_items' => $total, 'per_page' => $perPage]);
    }

    public function no_items(): void
    {
        echo 'Nog geen aanvragen gevonden.';
    }

    protected function column_cb($item): string
    {
        return sprintf('<input type="checkbox" name="appointment[]" value="%d" />', $item->id);
    }

    protected function column_name($item): string
    {
        $url = Admin::detailUrl($item->id);
        $deleteUrl = wp_nonce_url(
            admin_url('admin-post.php?action=sg_appointment_delete&id=' . $item->id),
            "sg_appointment_delete_{$item->id}",
        );

        $title = sprintf(
            '<strong><a class="row-title" href="%s">%s</a></strong><span class="sg-muted">%s</span>',
            esc_url($url),
            esc_html($item->name),
            esc_html($item->email),
        );

        return $title . $this->row_actions([
            'view' => sprintf('<a href="%s">Bekijken</a>', esc_url($url)),
            'email' => sprintf('<a href="mailto:%s">Mailen</a>', esc_attr($item->email)),
            'delete' => sprintf(
                '<a href="%s" class="submitdelete" onclick="return confirm(\'Deze aanvraag definitief verwijderen?\')">Verwijderen</a>',
                esc_url($deleteUrl),
            ),
        ]);
    }

    protected function column_shoot_type($item): string
    {
        return esc_html($item->shoot_type);
    }

    protected function column_preferred_dates($item): string
    {
        return implode('<br>', array_map(
            static fn(string $date): string => esc_html(wp_date('D j M Y', strtotime($date . ' 12:00:00'))),
            $item->preferred_dates,
        ));
    }

    protected function column_status($item): string
    {
        return sprintf('<span class="sg-status sg-status--%s">%s</span>', esc_attr($item->status), esc_html(Status::label($item->status)));
    }

    protected function column_scheduled_at($item): string
    {
        return $item->scheduled_at ? esc_html(Mailer::formatDateTime($item->scheduled_at)) : '<span class="sg-muted">-</span>';
    }

    protected function column_created_at_gmt($item): string
    {
        $timestamp = strtotime($item->created_at_gmt . ' UTC');

        return sprintf(
            '<time datetime="%s" title="%s">%s</time>',
            esc_attr(gmdate('c', $timestamp)),
            esc_attr(wp_date('j F Y H:i', $timestamp)),
            esc_html(sprintf('%s geleden', human_time_diff($timestamp))),
        );
    }
}
