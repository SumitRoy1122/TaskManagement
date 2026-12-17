
<?php

if (!defined('ABSPATH')) {
    exit;
}

class ETM_Reports
{
    /**
     * Initialize report module.
     */
    public static function init()
    {
        add_action('wp_ajax_etm_get_reports', [
            __CLASS__,
            'ajax_get_reports'
        ]);
    }

    /**
     * Check report permissions.
     */
    private static function check_permission()
    {
        if (!current_user_can('etm_view_reports')) {
            return false;
        }

        return true;
    }

    /**
     * Get dashboard statistics.
     */
    public static function get_dashboard_stats()
    {
        global $wpdb;

        $tasks = $wpdb->prefix . 'etm_tasks';

        $stats = [];

        $stats['total_tasks'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $tasks"
        );

        $stats['pending_tasks'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $tasks WHERE status = 'pending'"
        );

        $stats['in_progress'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $tasks WHERE status = 'in_progress'"
        );

        $stats['completed'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $tasks WHERE status = 'completed'"
        );

        $stats['overdue'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $tasks
             WHERE due_date < %s
             AND status != 'completed'",
            current_time('mysql')
        );

        $stats['total_employees'] = (int) count(
            get_users([
                'role' => 'etm_employee',
                'fields' => 'ID'
            ])
        );

        return $stats;
    }

    /**
     * Get employee-wise task reports.
     */
    public static function get_employee_reports($user_id = 0)
    {
        global $wpdb;

        $tasks = $wpdb->prefix . 'etm_tasks';
        $logs = $wpdb->prefix . 'etm_time_logs';

        $sql = "
            SELECT
                u.ID AS employee_id,
                u.display_name AS employee_name,

                COUNT(t.id) AS total_tasks,

                SUM(
                    CASE WHEN t.status = 'pending'
                    THEN 1 ELSE 0 END
                ) AS pending_tasks,

                SUM(
                    CASE WHEN t.status = 'in_progress'
                    THEN 1 ELSE 0 END
                ) AS in_progress_tasks,

                SUM(
                    CASE WHEN t.status = 'completed'
                    THEN 1 ELSE 0 END
                ) AS completed_tasks,

                SUM(
                    CASE WHEN t.due_date < %s
                    AND t.status != 'completed'
                    THEN 1 ELSE 0 END
                ) AS overdue_tasks,

                COALESCE(
                    (SELECT SUM(l.duration)
                     FROM $logs l
                     WHERE l.user_id = u.ID),
                    0
                ) AS total_seconds

            FROM {$wpdb->users} u

            LEFT JOIN $tasks t
                ON t.assigned_to = u.ID

            INNER JOIN {$wpdb->usermeta} um
                ON um.user_id = u.ID
                AND um.meta_key = %s
                AND um.meta_value = %s
        ";

        $params = [
            current_time('mysql'),
            $wpdb->prefix . 'capabilities',
            'etm_employee'
        ];

        if ($user_id > 0) {
            $sql .= " WHERE u.ID = %d";
            $params[] = $user_id;
        }

        $sql .= "
            GROUP BY u.ID, u.display_name
            ORDER BY total_tasks DESC
        ";

        return $wpdb->get_results(
            $wpdb->prepare($sql, $params)
        );
    }

    /**
     * Get employee working hours.
     */
    public static function get_employee_working_hours(
        $user_id,
        $start_date = '',
        $end_date = ''
    ) {
        global $wpdb;

        $logs = $wpdb->prefix . 'etm_time_logs';

        $sql = "
            SELECT
                COALESCE(SUM(duration), 0) AS total_seconds,
                COUNT(*) AS total_sessions
            FROM $logs
            WHERE user_id = %d
        ";

        $params = [(int) $user_id];

        if ($start_date) {
            $sql .= " AND start_time >= %s";
            $params[] = $start_date . ' 00:00:00';
        }

        if ($end_date) {
            $sql .= " AND start_time <= %s";
            $params[] = $end_date . ' 23:59:59';
        }

        return $wpdb->get_row(
            $wpdb->prepare($sql, $params)
        );
    }

    /**
     * Get date-wise task reports.
     */
    public static function get_datewise_reports(
        $start_date,
        $end_date
    ) {
        global $wpdb;

        $tasks = $wpdb->prefix . 'etm_tasks';

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    DATE(created_at) AS report_date,
                    COUNT(*) AS total_tasks,

                    SUM(status = 'pending') AS pending,
                    SUM(status = 'in_progress') AS in_progress,
                    SUM(status = 'completed') AS completed

                FROM $tasks

                WHERE created_at BETWEEN %s AND %s

                GROUP BY DATE(created_at)

                ORDER BY report_date ASC",

                $start_date . ' 00:00:00',
                $end_date . ' 23:59:59'
            )
        );
    }

    /**
     * Get priority-wise task reports.
     */
    public static function get_priority_reports()
    {
        global $wpdb;

        $tasks = $wpdb->prefix . 'etm_tasks';

        return $wpdb->get_results(
            "SELECT
                priority,
                COUNT(*) AS total_tasks

            FROM $tasks

            GROUP BY priority

            ORDER BY total_tasks DESC"
        );
    }

    /**
     * Get task completion percentage.
     */
    public static function get_completion_percentage()
    {
        global $wpdb;

        $tasks = $wpdb->prefix . 'etm_tasks';

        $total = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM $tasks"
        );

        if ($total === 0) {
            return 0;
        }

        $completed = (int) $wpdb->get_var(
            "SELECT COUNT(*)
             FROM $tasks
             WHERE status = 'completed'"
        );

        return round(($completed / $total) * 100, 2);
    }

    /**
     * Get recent task activity.
     */
    public static function get_recent_activity($limit = 10)
    {
        global $wpdb;

        $activity = $wpdb->prefix . 'etm_activity';

        $limit = max(1, min(100, absint($limit)));

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    a.*,
                    u.display_name AS user_name

                FROM $activity a

                LEFT JOIN {$wpdb->users} u
                    ON a.user_id = u.ID

                ORDER BY a.created_at DESC

                LIMIT %d",
                $limit
            )
        );
    }

    /**
     * AJAX: Get dashboard reports.
     */
    public static function ajax_get_reports()
    {
        check_ajax_referer('etm_reports_nonce', 'nonce');

        if (!self::check_permission()) {
            wp_send_json_error([
                'message' => 'Permission denied.'
            ], 403);
        }

        wp_send_json_success([
            'stats' => self::get_dashboard_stats(),

            'employees' => self::get_employee_reports(),

            'priorities' => self::get_priority_reports(),

            'completion_percentage' =>
                self::get_completion_percentage(),

            'recent_activity' =>
                self::get_recent_activity(10)
        ]);
    }
}
