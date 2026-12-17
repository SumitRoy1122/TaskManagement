
<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    echo '<p>Please log in to view task details.</p>';
    return;
}

global $wpdb;

$current_user_id = get_current_user_id();

$tasks_table = $wpdb->prefix . 'etm_tasks';
$comments_table = $wpdb->prefix . 'etm_comments';
$activity_table = $wpdb->prefix . 'etm_activity';
$logs_table = $wpdb->prefix . 'etm_time_logs';
$comments_table = esc_sql($comments_table);
$logs_table = esc_sql($logs_table);
// Get task ID
$task_id = absint(
    $_GET['task_id'] ?? 0
);

if (!$task_id) {
    echo '<p>Invalid task ID.</p>';
    return;
}

// Fetch task
$task = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM $tasks_table WHERE id = %d",
        $task_id
    )
);

if (!$task) {
    echo '<p>Task not found.</p>';
    return;
}

// Check permissions
$is_admin = current_user_can('etm_manage_tasks');

$is_manager = current_user_can('etm_view_team_tasks');

$is_employee = current_user_can('etm_view_own_tasks');

$can_manage = current_user_can('etm_create_tasks');

$can_view = false;

// Admin can view all tasks
if ($is_admin) {
    $can_view = true;
}

// Employee can view assigned tasks
if (
    $is_employee &&
    (int) $task->assigned_to === $current_user_id
) {
    $can_view = true;
}

// Manager can view tasks they created
if (
    $is_manager &&
    (int) $task->created_by === $current_user_id
) {
    $can_view = true;
}

// Deny unauthorized access
if (!$can_view) {
    echo '<p>You are not authorized to view this task.</p>';
    return;
}

// Employee information
$employee = get_user_by(
    'id',
    $task->assigned_to
);

$creator = get_user_by(
    'id',
    $task->created_by
);

// Status colors
$status_colors = [
    'pending' => '#64748b',
    'in_progress' => '#2563eb',
    'on_hold' => '#d97706',
    'review' => '#9333ea',
    'completed' => '#16a34a'
];

$priority_colors = [
    'low' => '#16a34a',
    'medium' => '#2563eb',
    'high' => '#d97706',
    'urgent' => '#dc2626'
];

$status_color = $status_colors[$task->status]
    ?? '#64748b';

$priority_color = $priority_colors[$task->priority]
    ?? '#64748b';

// Get comments
$comments = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT c.*, u.display_name
         FROM $comments_table c
         LEFT JOIN {$wpdb->users} u
         ON c.user_id = u.ID
         WHERE c.task_id = %d
         ORDER BY c.created_at DESC",
        $task_id
    )
);

// Get activity
$activities = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT a.*, u.display_name
         FROM $activity_table a
         LEFT JOIN {$wpdb->users} u
         ON a.user_id = u.ID
         WHERE a.task_id = %d
         ORDER BY a.created_at DESC
         LIMIT 20",
        $task_id
    )
);

// Get time logs
$time_logs = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT l.*, u.display_name
         FROM $logs_table l
         LEFT JOIN {$wpdb->users} u
         ON l.user_id = u.ID
         WHERE l.task_id = %d
         ORDER BY l.start_time DESC",
        $task_id
    )
);

// Total working seconds
$total_seconds = (int) $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COALESCE(SUM(duration), 0)
         FROM $logs_table
         WHERE task_id = %d",
        $task_id
    )
);

$total_hours = floor($total_seconds / 3600);

$total_minutes = floor(
    ($total_seconds % 3600) / 60
);

$can_comment = $can_view;

// Check whether current user owns an active timer
$active_timer = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT *
         FROM $logs_table
         WHERE task_id = %d
         AND user_id = %d
         AND end_time IS NULL
         ORDER BY id DESC
         LIMIT 1",
        $task_id,
        $current_user_id
    )
);

?>

<div class="etm-task-details">

    <!-- Header -->

    <div class="etm-task-header">

        <div>
            <h2>
                <?php echo esc_html($task->title); ?>
            </h2>

            <p>
                Task ID: #<?php echo esc_html($task->id); ?>
            </p>
        </div>

        <a href="<?php echo esc_url(
            remove_query_arg('task_id')
        ); ?>" class="etm-back-btn">
            Back to Tasks
        </a>

    </div>


    <!-- Task Overview -->

    <div class="etm-task-grid">

        <div class="etm-task-main">

            <div class="etm-panel">

                <h3>Task Description</h3>

                <div class="etm-description">

                    <?php
                    echo wpautop(
                        esc_html($task->description)
                    );
                    ?>

                </div>

            </div>


            <!-- Task Information -->

            <div class="etm-panel">

                <h3>Task Information</h3>

                <div class="etm-info-grid">

                    <div>
                        <label>Status</label>

                        <span
                            class="etm-badge"
                            style="background:<?php echo esc_attr($status_color); ?>"
                        >
                            <?php
                            echo esc_html(
                                ucwords(str_replace(
                                    '_',
                                    ' ',
                                    $task->status
                                ))
                            );
                            ?>
                        </span>
                    </div>

                    <div>
                        <label>Priority</label>

                        <span
                            class="etm-badge"
                            style="background:<?php echo esc_attr($priority_color); ?>"
                        >
                            <?php
                            echo esc_html(
                                ucfirst($task->priority)
                            );
                            ?>
                        </span>
                    </div>

                    <div>
                        <label>Start Date</label>

                        <strong>
                            <?php echo esc_html(
                                $task->start_date ?: 'Not specified'
                            ); ?>
                        </strong>
                    </div>

                    <div>
                        <label>Deadline</label>

                        <strong>
                            <?php echo esc_html(
                                $task->due_date ?: 'Not specified'
                            ); ?>
                        </strong>
                    </div>

                    <div>
                        <label>Assigned Employee</label>

                        <strong>
                            <?php echo esc_html(
                                $employee
                                    ? $employee->display_name
                                    : 'Unknown'
                            ); ?>
                        </strong>
                    </div>

                    <div>
                        <label>Created By</label>

                        <strong>
                            <?php echo esc_html(
                                $creator
                                    ? $creator->display_name
                                    : 'Unknown'
                            ); ?>
                        </strong>
                    </div>

                </div>

            </div>


            <!-- Time Tracking -->

            <div class="etm-panel">

                <h3>Time Tracking</h3>

                <div class="etm-time-summary">

                    <div>
                        <label>Total Working Time</label>

                        <h2>
                            <?php
                            echo esc_html(
                                sprintf(
                                    '%02d:%02d',
                                    $total_hours,
                                    $total_minutes
                                )
                            );
                            ?>
                        </h2>
                    </div>

                </div>

                <?php if ($is_employee && $current_user_id === (int) $task->assigned_to): ?>

                    <div class="etm-timer-actions">

                        <?php if (!$active_timer): ?>

                            <button
                                type="button"
                                id="etm-start-timer"
                                data-task-id="<?php echo esc_attr($task_id); ?>"
                            >
                                Start Timer
                            </button>

                        <?php else: ?>

                            <button
                                type="button"
                                id="etm-stop-timer"
                                data-task-id="<?php echo esc_attr($task_id); ?>"
                            >
                                Stop Timer
                            </button>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

                <h4>Time Log History</h4>

                <table class="etm-table">

                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Duration</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($time_logs): ?>

                        <?php foreach ($time_logs as $log): ?>

                            <tr>

                                <td>
                                    <?php echo esc_html(
                                        $log->display_name ?? 'Unknown'
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo esc_html($log->start_time); ?>
                                </td>

                                <td>
                                    <?php echo esc_html(
                                        $log->end_time ?: 'Running'
                                    ); ?>
                                </td>

                                <td>
                                    <?php
                                    $seconds = (int) $log->duration;

                                    echo esc_html(
                                        floor($seconds / 3600) . 'h ' .
                                        floor(($seconds % 3600) / 60) . 'm'
                                    );
                                    ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">No time logs available.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- Comments -->

            <div class="etm-panel">

                <h3>Task Comments</h3>

                <?php if ($can_comment): ?>

                    <form id="etm-comment-form">

                        <?php wp_nonce_field(
                            'etm_add_comment',
                            'etm_comment_nonce'
                        ); ?>

                        <input
                            type="hidden"
                            name="task_id"
                            value="<?php echo esc_attr($task_id); ?>"
                        >

                        <textarea
                            name="comment"
                            id="etm-comment"
                            placeholder="Write your comment..."
                            required
                        ></textarea>

                        <button type="submit">
                            Add Comment
                        </button>

                    </form>

                <?php endif; ?>

                <div class="etm-comments">

                    <?php if ($comments): ?>

                        <?php foreach ($comments as $comment): ?>

                            <div class="etm-comment">

                                <strong>
                                    <?php echo esc_html(
                                        $comment->display_name ?? 'Unknown'
                                    ); ?>
                                </strong>

                                <small>
                                    <?php echo esc_html(
                                        $comment->created_at
                                    ); ?>
                                </small>

                                <p>
                                    <?php echo nl2br(
                                        esc_html($comment->comment)
                                    ); ?>
                                </p>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p>No comments available.</p>

                    <?php endif; ?>

                </div>

            </div>

        </div>


        <!-- Activity Sidebar -->

        <div class="etm-task-sidebar">

            <div class="etm-panel">

                <h3>Task Activity</h3>

                <div class="etm-activity-list">

                    <?php if ($activities): ?>

                        <?php foreach ($activities as $activity): ?>

                            <div class="etm-activity-item">

                                <strong>
                                    <?php echo esc_html(
                                        $activity->display_name ?? 'Unknown'
                                    ); ?>
                                </strong>

                                <p>
                                    <?php echo esc_html(
                                        $activity->action
                                    ); ?>
                                </p>

                                <small>
                                    <?php echo esc_html(
                                        $activity->created_at
                                    ); ?>
                                </small>

                                <?php if ($activity->details): ?>

                                    <p>
                                        <?php echo esc_html(
                                            $activity->details
                                        ); ?>
                                    </p>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p>No activity recorded.</p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>
