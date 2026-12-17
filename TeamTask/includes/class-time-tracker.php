
<?php

if (!defined('ABSPATH')) {
    exit;
}

class ETM_Time_Tracker
{
    /**
     * Initialize time tracking hooks.
     */
    public static function init()
    {
        add_action(
            'wp_ajax_etm_start_timer',
            [__CLASS__, 'ajax_start_timer']
        );

        add_action(
            'wp_ajax_etm_stop_timer',
            [__CLASS__, 'ajax_stop_timer']
        );

        add_action(
            'wp_ajax_etm_get_active_timer',
            [__CLASS__, 'ajax_get_active_timer']
        );
    }

    /**
     * Get database table names.
     */
    private static function tables()
    {
        global $wpdb;

        return [
            'tasks' => $wpdb->prefix . 'etm_tasks',
            'logs' => $wpdb->prefix . 'etm_time_logs',
            'activity' => $wpdb->prefix . 'etm_activity'
        ];
    }

    /**
     * Verify employee can access task.
     */
    private static function can_access_task($task_id, $user_id)
    {
        global $wpdb;

        $tables = self::tables();

        $task = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, assigned_to
                 FROM {$tables['tasks']}
                 WHERE id = %d",
                $task_id
            )
        );

        if (!$task) {
            return false;
        }

        // Administrators can track any task.
        if (user_can($user_id, 'etm_manage_tasks')) {
            return true;
        }

        // Employees can track their assigned tasks.
        if ((int) $task->assigned_to === (int) $user_id) {
            return true;
        }

        return false;
    }

    /**
     * Record activity.
     */
    private static function log_activity(
        $task_id,
        $user_id,
        $action,
        $details = ''
    ) {
        global $wpdb;

        $tables = self::tables();

        return $wpdb->insert(
            $tables['activity'],
            [
                'task_id' => $task_id,
                'user_id' => $user_id,
                'action' => $action,
                'details' => $details,
                'created_at' => current_time('mysql', true)
            ],
            ['%d', '%d', '%s', '%s', '%s']
        );
    }

    /**
     * Start timer.
     */
    public static function start_timer($task_id, $user_id = 0)
    {
        global $wpdb;

        $task_id = absint($task_id);

        $user_id = $user_id
            ? absint($user_id)
            : get_current_user_id();

        if (!$user_id || !$task_id) {
            return new WP_Error(
                'invalid_data',
                'Invalid task or user.'
            );
        }

        if (!user_can($user_id, 'etm_track_time')) {
            return new WP_Error(
                'permission_denied',
                'You cannot track working time.'
            );
        }

        if (!self::can_access_task($task_id, $user_id)) {
            return new WP_Error(
                'access_denied',
                'You cannot access this task.'
            );
        }

        $tables = self::tables();

        // Prevent another timer from running for this user.
        $active = self::get_active_timer($user_id);

        if ($active) {
            return new WP_Error(
                'timer_already_running',
                'You already have an active timer.'
            );
        }

        $now = current_time('mysql', true);

        $wpdb->query('START TRANSACTION');

        $result = $wpdb->insert(
            $tables['logs'],
            [
                'task_id' => $task_id,
                'user_id' => $user_id,
                'start_time' => $now,
                'end_time' => null,
                'duration' => 0,
                'created_at' => $now
            ],
            [
                '%d',
                '%d',
                '%s',
                '%s',
                '%d',
                '%s'
            ]
        );

        if (!$result) {
            $wpdb->query('ROLLBACK');

            return new WP_Error(
                'timer_start_failed',
                'Unable to start timer.'
            );
        }

        $log_id = $wpdb->insert_id;

        $activity = self::log_activity(
            $task_id,
            $user_id,
            'timer_started',
            'Employee started working on the task.'
        );

        if (!$activity) {
            $wpdb->query('ROLLBACK');

            return new WP_Error(
                'activity_log_failed',
                'Unable to record timer activity.'
            );
        }

        $wpdb->query('COMMIT');

        return [
            'success' => true,
            'log_id' => $log_id,
            'task_id' => $task_id,
            'start_time' => $now,
            'message' => 'Timer started successfully.'
        ];
    }

    /**
     * Stop timer.
     */
    public static function stop_timer($task_id = 0, $user_id = 0)
    {
        global $wpdb;

        $user_id = $user_id
            ? absint($user_id)
            : get_current_user_id();

        $task_id = absint($task_id);

        if (!$user_id) {
            return new WP_Error(
                'invalid_user',
                'Invalid user.'
            );
        }

        if (!user_can($user_id, 'etm_track_time')) {
            return new WP_Error(
                'permission_denied',
                'You cannot stop the timer.'
            );
        }

        $tables = self::tables();

        $wpdb->query('START TRANSACTION');

        $sql = "SELECT *
                FROM {$tables['logs']}
                WHERE user_id = %d
                AND end_time IS NULL";

        $args = [$user_id];

        if ($task_id) {
            $sql .= " AND task_id = %d";
            $args[] = $task_id;
        }

        $sql .= " ORDER BY id DESC LIMIT 1 FOR UPDATE";

        $active = $wpdb->get_row(
            $wpdb->prepare($sql, $args)
        );

        if (!$active) {
            $wpdb->query('ROLLBACK');

            return new WP_Error(
                'no_active_timer',
                'No active timer found.'
            );
        }

        if (!self::can_access_task($active->task_id, $user_id)) {
            $wpdb->query('ROLLBACK');

            return new WP_Error(
                'access_denied',
                'You cannot access this task.'
            );
        }

        $start_timestamp = strtotime($active->start_time . ' UTC');
        $end_time = current_time('mysql', true);
        $end_timestamp = strtotime($end_time . ' UTC');

        $duration = max(
            0,
            $end_timestamp - $start_timestamp
        );

        $updated = $wpdb->update(
            $tables['logs'],
            [
                'end_time' => $end_time,
                'duration' => $duration
            ],
            [
                'id' => $active->id,
                'user_id' => $user_id,
                'end_time' => null
            ],
            ['%s', '%d'],
            ['%d', '%d', '%s']
        );

        if ($updated !== 1) {
            $wpdb->query('ROLLBACK');

            return new WP_Error(
                'timer_stop_failed',
                'Unable to stop timer.'
            );
        }

        $activity = self::log_activity(
            $active->task_id,
            $user_id,
            'timer_stopped',
            'Employee stopped working. Duration: ' .
            self::format_duration($duration)
        );

        if (!$activity) {
            $wpdb->query('ROLLBACK');

            return new WP_Error(
                'activity_log_failed',
                'Unable to record timer activity.'
            );
        }

        $wpdb->query('COMMIT');

        return [
            'success' => true,
            'task_id' => (int) $active->task_id,
            'duration' => $duration,
            'formatted_duration' => self::format_duration($duration),
            'message' => 'Timer stopped successfully.'
        ];
    }

    /**
     * Get active timer for employee.
     */
    public static function get_active_timer($user_id = 0)
    {
        global $wpdb;

        $user_id = $user_id
            ? absint($user_id)
            : get_current_user_id();

        if (!$user_id) {
            return false;
        }

        $tables = self::tables();

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM {$tables['logs']}
                 WHERE user_id = %d
                 AND end_time IS NULL
                 ORDER BY id DESC
                 LIMIT 1",
                $user_id
            )
        );
    }

    /**
     * Calculate total task working time.
     */
    public static function get_task_total_time($task_id)
    {
        global $wpdb;

        $tables = self::tables();

        $total = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(duration), 0)
                 FROM {$tables['logs']}
                 WHERE task_id = %d",
                absint($task_id)
            )
        );

        $active = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT start_time
                 FROM {$tables['logs']}
                 WHERE task_id = %d
                 AND end_time IS NULL",
                absint($task_id)
            )
        );

        if ($active) {
            $start = strtotime($active->start_time . ' UTC');
            $now = current_time('timestamp', true);

            $total += max(0, $now - $start);
        }

        return (int) $total;
    }

    /**
     * Calculate employee total working time.
     */
    public static function get_employee_total_time(
        $user_id,
        $start_date = '',
        $end_date = ''
    ) {
        global $wpdb;

        $tables = self::tables();

        $sql = "SELECT COALESCE(SUM(duration), 0)
                FROM {$tables['logs']}
                WHERE user_id = %d";

        $args = [absint($user_id)];

        if ($start_date) {
            $sql .= " AND start_time >= %s";
            $args[] = $start_date . ' 00:00:00';
        }

        if ($end_date) {
            $sql .= " AND start_time <= %s";
            $args[] = $end_date . ' 23:59:59';
        }

        $total = (int) $wpdb->get_var(
            $wpdb->prepare($sql, $args)
        );

        // Include currently running timer.
        $active = self::get_active_timer($user_id);

        if ($active) {
            $include = true;

            if ($start_date && substr(
                $active->start_time, 0, 10
            ) < $start_date) {
                $include = false;
            }

            if ($end_date && substr(
                $active->start_time, 0, 10
            ) > $end_date) {
                $include = false;
            }

            if ($include) {
                $start = strtotime(
                    $active->start_time . ' UTC'
                );

                $now = current_time('timestamp', true);

                $total += max(0, $now - $start);
            }
        }

        return $total;
    }

    /**
     * Format seconds into hours, minutes and seconds.
     */
    public static function format_duration($seconds)
    {
        $seconds = max(0, (int) $seconds);

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $remaining = $seconds % 60;

        return sprintf(
            '%02d:%02d:%02d',
            $hours,
            $minutes,
            $remaining
        );
    }

    /**
     * AJAX: Start timer.
     */
    public static function ajax_start_timer()
    {
        check_ajax_referer('etm_timer_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error([
                'message' => 'Please log in first.'
            ], 401);
        }

        $task_id = absint($_POST['task_id'] ?? 0);

        $result = self::start_timer($task_id);

        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => $result->get_error_message()
            ], 400);
        }

        wp_send_json_success($result);
    }

    /**
     * AJAX: Stop timer.
     */
    public static function ajax_stop_timer()
    {
        check_ajax_referer('etm_timer_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error([
                'message' => 'Please log in first.'
            ], 401);
        }

        $task_id = absint($_POST['task_id'] ?? 0);

        $result = self::stop_timer($task_id);

        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => $result->get_error_message()
            ], 400);
        }

        wp_send_json_success($result);
    }

    /**
     * AJAX: Get active timer.
     */
    public static function ajax_get_active_timer()
    {
        check_ajax_referer('etm_timer_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error([
                'message' => 'Please log in first.'
            ], 401);
        }

        $timer = self::get_active_timer();

        if (!$timer) {
            wp_send_json_success([
                'active' => false,
                'message' => 'No active timer.'
            ]);
        }

        $start = strtotime($timer->start_time . ' UTC');
        $now = current_time('timestamp', true);

        $elapsed = max(0, $now - $start);

        wp_send_json_success([
            'active' => true,
            'task_id' => (int) $timer->task_id,
            'log_id' => (int) $timer->id,
            'start_time' => $timer->start_time,
            'elapsed' => $elapsed,
            'formatted_duration' => self::format_duration($elapsed)
        ]);
    }
}
