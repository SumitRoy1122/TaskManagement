
<?php
/**
 * Employee Task Manager - AJAX Handler
 *
 * File: includes/class-ajax.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class ETM_Ajax
{
    private static $tasks_table;
    private static $time_table;
    private static $comments_table;
    private static $activity_table;

    /**
     * Register AJAX actions.
     */
    public static function init()
    {
        global $wpdb;

        self::$tasks_table    = $wpdb->prefix . 'etm_tasks';
        self::$time_table     = $wpdb->prefix . 'etm_time_logs';
        self::$comments_table = $wpdb->prefix . 'etm_comments';
        self::$activity_table = $wpdb->prefix . 'etm_activity';

        add_action('wp_ajax_etm_update_task_status', [__CLASS__, 'update_task_status']);
        add_action('wp_ajax_etm_start_timer', [__CLASS__, 'start_timer']);
        add_action('wp_ajax_etm_stop_timer', [__CLASS__, 'stop_timer']);
        add_action('wp_ajax_etm_add_comment', [__CLASS__, 'add_comment']);
        add_action('wp_ajax_etm_get_comments', [__CLASS__, 'get_comments']);
    }

    /**
     * Verify AJAX nonce.
     */
    private static function verify_request()
    {
        check_ajax_referer('etm_ajax_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error([
                'message' => 'You must log in first.'
            ], 401);
        }
    }

    /**
     * Get a task and verify that the current user can access it.
     *
     * Admin: all tasks.
     * Manager: tasks created by that manager.
     * Employee: tasks assigned to that employee.
     */
    private static function get_accessible_task($task_id)
    {
        global $wpdb;

        $task = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::$tasks_table . " WHERE id = %d",
                $task_id
            )
        );

        if (!$task) {
            wp_send_json_error([
                'message' => 'Task not found.'
            ], 404);
        }

        $user_id = get_current_user_id();

        $is_admin = current_user_can('etm_manage_tasks');

        $is_manager = (
            current_user_can('etm_view_team_tasks')
            && (int) $task->created_by === $user_id
        );

        $is_assignee = (
            current_user_can('etm_view_own_tasks')
            && (int) $task->assigned_to === $user_id
        );

        if (!$is_admin && !$is_manager && !$is_assignee) {
            wp_send_json_error([
                'message' => 'You are not allowed to access this task.'
            ], 403);
        }

        return $task;
    }

    /**
     * Record task activity.
     */
    private static function log_activity($task_id, $action, $details = '')
    {
        global $wpdb;

        $wpdb->insert(
            self::$activity_table,
            [
                'task_id' => absint($task_id),
                'user_id' => get_current_user_id(),
                'action' => sanitize_key($action),
                'details' => sanitize_textarea_field($details),
                'created_at' => current_time('mysql')
            ],
            ['%d', '%d', '%s', '%s', '%s']
        );
    }

    /**
     * Update task status.
     */
    public static function update_task_status()
    {
        global $wpdb;

        self::verify_request();

        if (
            !current_user_can('etm_update_tasks')
            && !current_user_can('etm_manage_tasks')
        ) {
            wp_send_json_error([
                'message' => 'You do not have permission to update tasks.'
            ], 403);
        }

        $task_id = isset($_POST['task_id'])
            ? absint(wp_unslash($_POST['task_id']))
            : 0;

        $new_status = isset($_POST['status'])
            ? sanitize_key(wp_unslash($_POST['status']))
            : '';

        if (!$task_id) {
            wp_send_json_error([
                'message' => 'Invalid task ID.'
            ], 400);
        }

        $allowed_statuses = [
            'pending',
            'in_progress',
            'on_hold',
            'review',
            'completed'
        ];

        if (!in_array($new_status, $allowed_statuses, true)) {
            wp_send_json_error([
                'message' => 'Invalid task status.'
            ], 400);
        }

        $task = self::get_accessible_task($task_id);

        $old_status = $task->status;

        if ($old_status === $new_status) {
            wp_send_json_success([
                'message' => 'Task already has this status.',
                'status' => $new_status
            ]);
        }

        $updated = $wpdb->update(
            self::$tasks_table,
            [
                'status' => $new_status,
                'updated_at' => current_time('mysql')
            ],
            ['id' => $task_id],
            ['%s', '%s'],
            ['%d']
        );

        if ($updated === false) {
            wp_send_json_error([
                'message' => 'Unable to update task status.'
            ], 500);
        }

        self::log_activity(
            $task_id,
            'status_changed',
            sprintf(
                'Task status changed from %s to %s.',
                $old_status,
                $new_status
            )
        );

        wp_send_json_success([
            'message' => 'Task status updated successfully.',
            'status' => $new_status
        ]);
    }

    /**
     * Start a task timer.
     *
     * Only the assigned employee or an administrator can track
     * time against a task.
     */
    public static function start_timer()
    {
        global $wpdb;

        self::verify_request();

        if (!current_user_can('etm_track_time')) {
            wp_send_json_error([
                'message' => 'You do not have permission to track time.'
            ], 403);
        }

        $task_id = isset($_POST['task_id'])
            ? absint(wp_unslash($_POST['task_id']))
            : 0;

        if (!$task_id) {
            wp_send_json_error([
                'message' => 'Invalid task ID.'
            ], 400);
        }

        $task = self::get_accessible_task($task_id);
        $user_id = get_current_user_id();

        $is_admin = current_user_can('etm_manage_tasks');

        if (
            !$is_admin
            && (int) $task->assigned_to !== $user_id
        ) {
            wp_send_json_error([
                'message' => 'Only the assigned employee can track time for this task.'
            ], 403);
        }

        if ($task->status === 'completed') {
            wp_send_json_error([
                'message' => 'You cannot start a timer for a completed task.'
            ], 400);
        }

        // Allow only one active timer per user.
        $active_timer = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::$time_table . "
                 WHERE user_id = %d
                 AND end_time IS NULL
                 ORDER BY id DESC
                 LIMIT 1",
                $user_id
            )
        );

        if ($active_timer) {
            wp_send_json_error([
                'message' => 'You already have an active timer. Stop it before starting another.',
                'active_task_id' => (int) $active_timer->task_id
            ], 409);
        }

        $started_at = current_time('mysql');

        $inserted = $wpdb->insert(
            self::$time_table,
            [
                'task_id' => $task_id,
                'user_id' => $user_id,
                'start_time' => $started_at,
                'end_time' => null,
                'duration' => 0,
                'created_at' => $started_at
            ],
            ['%d', '%d', '%s', '%s', '%d', '%s']
        );

        if (!$inserted) {
            wp_send_json_error([
                'message' => 'Unable to start timer.'
            ], 500);
        }

        // Automatically move pending tasks to in progress.
        if ($task->status === 'pending') {
            $wpdb->update(
                self::$tasks_table,
                [
                    'status' => 'in_progress',
                    'updated_at' => $started_at
                ],
                ['id' => $task_id],
                ['%s', '%s'],
                ['%d']
            );

            self::log_activity(
                $task_id,
                'status_changed',
                'Task status changed from pending to in progress.'
            );
        }

        self::log_activity(
            $task_id,
            'timer_started',
            'Task timer started.'
        );

        wp_send_json_success([
            'message' => 'Timer started successfully.',
            'timer_id' => (int) $wpdb->insert_id,
            'task_id' => $task_id,
            'start_time' => $started_at
        ]);
    }

    /**
     * Stop the active task timer.
     *
     * Duration is calculated on the server, not trusted from JavaScript.
     */
    public static function stop_timer()
    {
        global $wpdb;

        self::verify_request();

        if (!current_user_can('etm_track_time')) {
            wp_send_json_error([
                'message' => 'You do not have permission to track time.'
            ], 403);
        }

        $task_id = isset($_POST['task_id'])
            ? absint(wp_unslash($_POST['task_id']))
            : 0;

        if (!$task_id) {
            wp_send_json_error([
                'message' => 'Invalid task ID.'
            ], 400);
        }

        $task = self::get_accessible_task($task_id);
        $user_id = get_current_user_id();

        $is_admin = current_user_can('etm_manage_tasks');

        if (
            !$is_admin
            && (int) $task->assigned_to !== $user_id
        ) {
            wp_send_json_error([
                'message' => 'Only the assigned employee can stop this timer.'
            ], 403);
        }

        $timer = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::$time_table . "
                 WHERE task_id = %d
                 AND user_id = %d
                 AND end_time IS NULL
                 ORDER BY id DESC
                 LIMIT 1",
                $task_id,
                $user_id
            )
        );

        if (!$timer) {
            wp_send_json_error([
                'message' => 'No active timer found for this task.'
            ], 404);
        }

        $ended_at = current_time('mysql');

        try {
            $timezone = wp_timezone();

            $start = new DateTimeImmutable(
                $timer->start_time,
                $timezone
            );

            $end = new DateTimeImmutable(
                $ended_at,
                $timezone
            );

            $duration = max(
                0,
                $end->getTimestamp() - $start->getTimestamp()
            );

        } catch (Exception $exception) {
            wp_send_json_error([
                'message' => 'Unable to calculate timer duration.'
            ], 500);
        }

        $updated = $wpdb->update(
            self::$time_table,
            [
                'end_time' => $ended_at,
                'duration' => $duration
            ],
            [
                'id' => (int) $timer->id,
                'user_id' => $user_id,
                'end_time' => null
            ],
            ['%s', '%d'],
            ['%d', '%d', '%s']
        );

        if ($updated === false || $updated === 0) {
            wp_send_json_error([
                'message' => 'Unable to stop timer. It may already have been stopped.'
            ], 500);
        }

        self::log_activity(
            $task_id,
            'timer_stopped',
            sprintf(
                'Task timer stopped. Recorded duration: %s seconds.',
                $duration
            )
        );

        wp_send_json_success([
            'message' => 'Timer stopped successfully.',
            'task_id' => $task_id,
            'duration' => $duration,
            'duration_formatted' => sprintf(
                '%02d:%02d:%02d',
                floor($duration / 3600),
                floor(($duration % 3600) / 60),
                $duration % 60
            ),
            'end_time' => $ended_at
        ]);
    }

    /**
     * Add a comment to a task.
     */
    public static function add_comment()
    {
        global $wpdb;

        self::verify_request();

        $task_id = isset($_POST['task_id'])
            ? absint(wp_unslash($_POST['task_id']))
            : 0;

        $comment = isset($_POST['comment'])
            ? sanitize_textarea_field(wp_unslash($_POST['comment']))
            : '';

        if (!$task_id) {
            wp_send_json_error([
                'message' => 'Invalid task ID.'
            ], 400);
        }

        if ($comment === '') {
            wp_send_json_error([
                'message' => 'Please enter a comment.'
            ], 400);
        }

        if (mb_strlen($comment) > 5000) {
            wp_send_json_error([
                'message' => 'Comment cannot exceed 5000 characters.'
            ], 400);
        }

        self::get_accessible_task($task_id);

        $user_id = get_current_user_id();
        $created_at = current_time('mysql');

        $inserted = $wpdb->insert(
            self::$comments_table,
            [
                'task_id' => $task_id,
                'user_id' => $user_id,
                'comment' => $comment,
                'created_at' => $created_at
            ],
            ['%d', '%d', '%s', '%s']
        );

        if (!$inserted) {
            wp_send_json_error([
                'message' => 'Unable to save comment.'
            ], 500);
        }

        self::log_activity(
            $task_id,
            'comment_added',
            'A comment was added to the task.'
        );

        wp_send_json_success([
            'message' => 'Comment added successfully.',
            'comment' => [
                'id' => (int) $wpdb->insert_id,
                'user' => wp_get_current_user()->display_name,
                'comment' => $comment,
                'created_at' => $created_at
            ]
        ]);
    }

    /**
     * Retrieve comments for a task.
     */
    public static function get_comments()
    {
        global $wpdb;

        self::verify_request();

        $task_id = isset($_POST['task_id'])
            ? absint(wp_unslash($_POST['task_id']))
            : 0;

        if (!$task_id) {
            wp_send_json_error([
                'message' => 'Invalid task ID.'
            ], 400);
        }

        self::get_accessible_task($task_id);

        $comments = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    c.id,
                    c.comment,
                    c.created_at,
                    c.user_id,
                    u.display_name
                 FROM " . self::$comments_table . " c
                 LEFT JOIN {$wpdb->users} u
                    ON u.ID = c.user_id
                 WHERE c.task_id = %d
                 ORDER BY c.created_at ASC, c.id ASC",
                $task_id
            )
        );

        $formatted_comments = [];

        foreach ($comments as $comment) {
            $formatted_comments[] = [
                'id' => (int) $comment->id,
                'user' => $comment->display_name
                    ? $comment->display_name
                    : 'Deleted User',
                'comment' => $comment->comment,
                'created_at' => $comment->created_at
            ];
        }

        wp_send_json_success([
            'comments' => $formatted_comments
        ]);
    }
}
