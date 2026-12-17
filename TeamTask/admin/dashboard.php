
<?php
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Permission check
if (!current_user_can('etm_manage_tasks')) {
    wp_die('You do not have permission to access this page.');
}

// Database tables
$tasks_table    = $wpdb->prefix . 'etm_tasks';
$activity_table = $wpdb->prefix . 'etm_activity';
$users_table    = $wpdb->users;

// Current date and time
$today = current_time('mysql');
$today_date = current_time('Y-m-d');

// ========================================
// TASK STATISTICS
// ========================================

// Total tasks
$total_tasks = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table"
);

// Pending tasks
$pending_tasks = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE status = 'pending'"
);

// In progress tasks
$inprogress_tasks = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE status = 'in_progress'"
);

// Completed tasks
$completed_tasks = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE status = 'completed'"
);

// On hold tasks
$onhold_tasks = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE status = 'on_hold'"
);

// Cancelled tasks
$cancelled_tasks = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE status = 'cancelled'"
);

// Overdue tasks
$overdue_tasks = (int) $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COUNT(*)
         FROM $tasks_table
         WHERE due_date < %s
         AND status NOT IN ('completed', 'cancelled')",
        $today
    )
);

// Upcoming tasks (next 7 days)
$upcoming_tasks = (int) $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COUNT(*)
         FROM $tasks_table
         WHERE due_date >= %s
         AND due_date <= %s
         AND status NOT IN ('completed', 'cancelled')",
        $today,
        date('Y-m-d 23:59:59', strtotime('+7 days', current_time('timestamp')))
    )
);

// ========================================
// EMPLOYEE STATISTICS
// ========================================

$employee_count = count(
    get_users(array(
        'role'   => 'etm_employee',
        'fields' => 'ID',
    ))
);

$manager_count = count(
    get_users(array(
        'role'   => 'etm_manager',
        'fields' => 'ID',
    ))
);

// ========================================
// PRIORITY STATISTICS
// ========================================

$low_priority = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE priority = 'low'"
);

$medium_priority = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE priority = 'medium'"
);

$high_priority = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE priority = 'high'"
);

$urgent_priority = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM $tasks_table WHERE priority = 'urgent'"
);

// ========================================
// RECENT TASKS
// ========================================

$recent_tasks = $wpdb->get_results(
    "SELECT t.*,
            u.display_name AS employee_name
     FROM $tasks_table t
     LEFT JOIN $users_table u
        ON t.assigned_to = u.ID
     ORDER BY t.id DESC
     LIMIT 8"
);

// ========================================
// UPCOMING DEADLINES
// ========================================

$deadlines = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT t.*,
                u.display_name AS employee_name
         FROM $tasks_table t
         LEFT JOIN $users_table u
            ON t.assigned_to = u.ID
         WHERE t.due_date >= %s
         AND t.due_date <= %s
         AND t.status NOT IN ('completed', 'cancelled')
         ORDER BY t.due_date ASC
         LIMIT 8",
        $today,
        date('Y-m-d 23:59:59', strtotime('+7 days', current_time('timestamp')))
    )
);

// ========================================
// RECENT ACTIVITIES
// ========================================

$recent_activities = $wpdb->get_results(
    "SELECT a.*,
            u.display_name,
            t.title AS task_title
     FROM $activity_table a
     LEFT JOIN $users_table u
        ON a.user_id = u.ID
     LEFT JOIN $tasks_table t
        ON a.task_id = t.id
     ORDER BY a.id DESC
     LIMIT 8"
);

// ========================================
// TASK COMPLETION PERCENTAGE
// ========================================

$completion_percentage = $total_tasks > 0
    ? round(($completed_tasks / $total_tasks) * 100)
    : 0;

// Status badge
if (!function_exists('etm_dashboard_status_badge')) {
    function etm_dashboard_status_badge($status)
    {
        $colors = array(
            'pending'     => '#f0ad4e',
            'in_progress' => '#2271b1',
            'completed'   => '#46b450',
            'on_hold'     => '#777777',
            'cancelled'   => '#dc3232',
        );

        $color = $colors[$status] ?? '#777777';

        return sprintf(
            '<span style="background:%s;color:#fff;padding:5px 9px;border-radius:4px;font-size:11px;">%s</span>',
            esc_attr($color),
            esc_html(ucwords(str_replace('_', ' ', $status)))
        );
    }
}

?>

<div class="wrap etm-dashboard">

    <div class="etm-dashboard-header">

        <div>
            <h1>Employee Task Manager</h1>
            <p>Monitor tasks, employees, deadlines and productivity.</p>
        </div>

        <div class="etm-dashboard-actions">

            <a href="<?php echo esc_url(admin_url('admin.php?page=etm-add-task')); ?>"
               class="button button-primary">
                + Create New Task
            </a>

            <a href="<?php echo esc_url(admin_url('admin.php?page=etm-reports')); ?>"
               class="button">
                View Reports
            </a>

        </div>

    </div>

    <!-- MAIN STATISTICS -->

    <div class="etm-dashboard-stats">

        <div class="etm-stat-card total">
            <div class="etm-stat-icon">
                <span class="dashicons dashicons-clipboard"></span>
            </div>

            <div>
                <p>Total Tasks</p>
                <h2><?php echo esc_html($total_tasks); ?></h2>
            </div>
        </div>

        <div class="etm-stat-card pending">
            <div class="etm-stat-icon">
                <span class="dashicons dashicons-clock"></span>
            </div>

            <div>
                <p>Pending Tasks</p>
                <h2><?php echo esc_html($pending_tasks); ?></h2>
            </div>
        </div>

        <div class="etm-stat-card progress">
            <div class="etm-stat-icon">
                <span class="dashicons dashicons-update"></span>
            </div>

            <div>
                <p>In Progress</p>
                <h2><?php echo esc_html($inprogress_tasks); ?></h2>
            </div>
        </div>

        <div class="etm-stat-card completed">
            <div class="etm-stat-icon">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>

            <div>
                <p>Completed Tasks</p>
                <h2><?php echo esc_html($completed_tasks); ?></h2>
            </div>
        </div>

        <div class="etm-stat-card overdue">
            <div class="etm-stat-icon">
                <span class="dashicons dashicons-warning"></span>
            </div>

            <div>
                <p>Overdue Tasks</p>
                <h2><?php echo esc_html($overdue_tasks); ?></h2>
            </div>
        </div>

        <div class="etm-stat-card employees">
            <div class="etm-stat-icon">
                <span class="dashicons dashicons-groups"></span>
            </div>

            <div>
                <p>Employees</p>
                <h2><?php echo esc_html($employee_count); ?></h2>
            </div>
        </div>

    </div>

    <!-- COMPLETION OVERVIEW -->

    <div class="etm-dashboard-grid">

        <div class="etm-dashboard-box">

            <h2>Task Completion Overview</h2>

            <div class="etm-progress-container">

                <div class="etm-progress-circle"
                     style="--progress:<?php echo esc_attr($completion_percentage); ?>">

                    <div class="etm-progress-inner">
                        <strong>
                            <?php echo esc_html($completion_percentage); ?>%
                        </strong>

                        <span>Completed</span>
                    </div>

                </div>

                <div class="etm-progress-details">

                    <p>
                        <span class="dot green"></span>
                        Completed:
                        <strong><?php echo esc_html($completed_tasks); ?></strong>
                    </p>

                    <p>
                        <span class="dot orange"></span>
                        Pending:
                        <strong><?php echo esc_html($pending_tasks); ?></strong>
                    </p>

                    <p>
                        <span class="dot blue"></span>
                        In Progress:
                        <strong><?php echo esc_html($inprogress_tasks); ?></strong>
                    </p>

                    <p>
                        <span class="dot gray"></span>
                        On Hold:
                        <strong><?php echo esc_html($onhold_tasks); ?></strong>
                    </p>

                </div>

            </div>

        </div>

        <!-- PRIORITY BREAKDOWN -->

        <div class="etm-dashboard-box">

            <h2>Task Priority Breakdown</h2>

            <div class="etm-priority-item">
                <div class="etm-priority-heading">
                    <span>Urgent</span>
                    <strong><?php echo esc_html($urgent_priority); ?></strong>
                </div>

                <div class="etm-priority-bar">
                    <div class="urgent-bar"
                         style="width:<?php echo esc_attr($total_tasks ? ($urgent_priority / $total_tasks) * 100 : 0); ?>%">
                    </div>
                </div>
            </div>

            <div class="etm-priority-item">
                <div class="etm-priority-heading">
                    <span>High</span>
                    <strong><?php echo esc_html($high_priority); ?></strong>
                </div>

                <div class="etm-priority-bar">
                    <div class="high-bar"
                         style="width:<?php echo esc_attr($total_tasks ? ($high_priority / $total_tasks) * 100 : 0); ?>%">
                    </div>
                </div>
            </div>

            <div class="etm-priority-item">
                <div class="etm-priority-heading">
                    <span>Medium</span>
                    <strong><?php echo esc_html($medium_priority); ?></strong>
                </div>

                <div class="etm-priority-bar">
                    <div class="medium-bar"
                         style="width:<?php echo esc_attr($total_tasks ? ($medium_priority / $total_tasks) * 100 : 0); ?>%">
                    </div>
                </div>
            </div>

            <div class="etm-priority-item">
                <div class="etm-priority-heading">
                    <span>Low</span>
                    <strong><?php echo esc_html($low_priority); ?></strong>
                </div>

                <div class="etm-priority-bar">
                    <div class="low-bar"
                         style="width:<?php echo esc_attr($total_tasks ? ($low_priority / $total_tasks) * 100 : 0); ?>%">
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- EMPLOYEE AND DEADLINE SUMMARY -->

    <div class="etm-dashboard-grid">

        <div class="etm-dashboard-box">

            <h2>Team Overview</h2>

            <div class="etm-team-stat">

                <div>
                    <span class="dashicons dashicons-groups"></span>
                    <strong>Employees</strong>
                </div>

                <strong><?php echo esc_html($employee_count); ?></strong>

            </div>

            <div class="etm-team-stat">

                <div>
                    <span class="dashicons dashicons-admin-users"></span>
                    <strong>Managers</strong>
                </div>

                <strong><?php echo esc_html($manager_count); ?></strong>

            </div>

            <div class="etm-team-stat">

                <div>
                    <span class="dashicons dashicons-calendar-alt"></span>
                    <strong>Upcoming Deadlines</strong>
                </div>

                <strong><?php echo esc_html($upcoming_tasks); ?></strong>

            </div>

            <div class="etm-team-stat">

                <div>
                    <span class="dashicons dashicons-pause"></span>
                    <strong>On Hold</strong>
                </div>

                <strong><?php echo esc_html($onhold_tasks); ?></strong>

            </div>

        </div>

        <!-- UPCOMING DEADLINES -->

        <div class="etm-dashboard-box">

            <div class="etm-box-heading">
                <h2>Upcoming Deadlines</h2>

                <a href="<?php echo esc_url(admin_url('admin.php?page=etm-tasks')); ?>">
                    View All
                </a>
            </div>

            <?php if (!empty($deadlines)) : ?>

                <div class="etm-deadline-list">

                    <?php foreach ($deadlines as $deadline) : ?>

                        <div class="etm-deadline-item">

                            <div>
                                <strong>
                                    <?php echo esc_html($deadline->title); ?>
                                </strong>

                                <small>
                                    <?php echo esc_html($deadline->employee_name ?: 'Unassigned'); ?>
                                </small>
                            </div>

                            <div class="etm-deadline-date">
                                <?php
                                echo esc_html(
                                    date_i18n(
                                        get_option('date_format'),
                                        strtotime($deadline->due_date)
                                    )
                                );
                                ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else : ?>

                <p>No upcoming deadlines.</p>

            <?php endif; ?>

        </div>

    </div>

    <!-- RECENT TASKS -->

    <div class="etm-dashboard-box etm-full-box">

        <div class="etm-box-heading">

            <h2>Recent Tasks</h2>

            <a href="<?php echo esc_url(admin_url('admin.php?page=etm-tasks')); ?>">
                View All Tasks
            </a>

        </div>

        <table class="widefat striped">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Task Name</th>
                    <th>Assigned Employee</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Deadline</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!empty($recent_tasks)) : ?>

                <?php foreach ($recent_tasks as $task) : ?>

                    <tr>

                        <td><?php echo esc_html($task->id); ?></td>

                        <td>
                            <strong>
                                <?php echo esc_html($task->title); ?>
                            </strong>
                        </td>

                        <td>
                            <?php echo esc_html($task->employee_name ?: 'Unassigned'); ?>
                        </td>

                        <td>
                            <?php echo esc_html(ucfirst($task->priority)); ?>
                        </td>

                        <td>
                            <?php
                            echo wp_kses_post(
                                etm_dashboard_status_badge($task->status)
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo $task->due_date
                                ? esc_html(
                                    date_i18n(
                                        get_option('date_format'),
                                        strtotime($task->due_date)
                                    )
                                )
                                : '-';
                            ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else : ?>

                <tr>
                    <td colspan="6">No tasks available.</td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

    <!-- RECENT ACTIVITY -->

    <div class="etm-dashboard-box etm-full-box">

        <div class="etm-box-heading">
            <h2>Recent Activities</h2>
        </div>

        <?php if (!empty($recent_activities)) : ?>

            <div class="etm-activity-list">

                <?php foreach ($recent_activities as $activity) : ?>

                    <div class="etm-activity-item">

                        <div class="etm-activity-icon">
                            <span class="dashicons dashicons-update"></span>
                        </div>

                        <div>

                            <strong>
                                <?php echo esc_html($activity->display_name ?: 'Unknown User'); ?>
                            </strong>

                            <p>
                                <?php echo esc_html($activity->description); ?>
                            </p>

                            <?php if (!empty($activity->task_title)) : ?>
                                <small>
                                    Task: <?php echo esc_html($activity->task_title); ?>
                                </small>
                            <?php endif; ?>

                            <small>
                                <?php
                                echo esc_html(
                                    mysql2date(
                                        get_option('date_format') . ' ' . get_option('time_format'),
                                        $activity->created_at
                                    )
                                );
                                ?>
                            </small>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else : ?>

            <p>No activities recorded yet.</p>

        <?php endif; ?>

    </div>

</div>

<style>

.etm-dashboard {
    margin-top: 20px;
}

.etm-dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.etm-dashboard-header h1 {
    font-size: 27px;
    margin-bottom: 5px;
}

.etm-dashboard-header p {
    color: #646970;
}

.etm-dashboard-actions {
    display: flex;
    gap: 10px;
}

.etm-dashboard-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 22px;
}

.etm-stat-card {
    display: flex;
    align-items: center;
    gap: 18px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 9px;
    padding: 22px;
}

.etm-stat-card p {
    margin: 0 0 8px;
    color: #646970;
}

.etm-stat-card h2 {
    margin: 0;
    font-size: 28px;
}

.etm-stat-icon {
    width: 48px;
    height: 48px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #f0f0f1;
    border-radius: 10px;
}

.etm-stat-icon .dashicons {
    font-size: 25px;
    width: 25px;
    height: 25px;
}

.etm-stat-card.total .etm-stat-icon {
    color: #2271b1;
    background: #e5f0ff;
}

.etm-stat-card.pending .etm-stat-icon {
    color: #dba617;
    background: #fff5d6;
}

.etm-stat-card.progress .etm-stat-icon {
    color: #2271b1;
    background: #e5f0ff;
}

.etm-stat-card.completed .etm-stat-icon {
    color: #008a20;
    background: #e3f7e8;
}

.etm-stat-card.overdue .etm-stat-icon {
    color: #d63638;
    background: #fce8e8;
}

.etm-stat-card.employees .etm-stat-icon {
    color: #8c55b8;
    background: #f1e8fa;
}

.etm-dashboard-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 22px;
}

.etm-dashboard-box {
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 9px;
    padding: 22px;
    margin-bottom: 22px;
    min-width: 0;
}

.etm-dashboard-box h2 {
    margin: 0 0 20px;
    font-size: 17px;
}

.etm-full-box {
    width: auto;
}

.etm-progress-container {
    display: flex;
    align-items: center;
    justify-content: space-around;
    flex-wrap: wrap;
    gap: 25px;
}

.etm-progress-circle {
    --progress: 0;
    width: 155px;
    height: 155px;
    border-radius: 50%;
    background: conic-gradient(
        #46b450 calc(var(--progress) * 1%),
        #eeeeee 0
    );
    display: flex;
    justify-content: center;
    align-items: center;
}

.etm-progress-inner {
    width: 120px;
    height: 120px;
    background: #fff;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.etm-progress-inner strong {
    font-size: 27px;
}

.etm-progress-inner span {
    color: #777;
    font-size: 12px;
}

.etm-progress-details p {
    display: flex;
    align-items: center;
    gap: 8px;
}

.dot {
    height: 10px;
    width: 10px;
    border-radius: 50%;
    display: inline-block;
}

.green { background: #46b450; }
.orange { background: #f0ad4e; }
.blue { background: #2271b1; }
.gray { background: #777; }

.etm-priority-item {
    margin-bottom: 22px;
}

.etm-priority-heading {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.etm-priority-bar {
    height: 9px;
    background: #eee;
    border-radius: 10px;
    overflow: hidden;
}

.etm-priority-bar div {
    height: 100%;
    border-radius: 10px;
}

.urgent-bar { background: #dc3232; }
.high-bar { background: #f0ad4e; }
.medium-bar { background: #2271b1; }
.low-bar { background: #46b450; }

.etm-team-stat {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #eee;
    padding: 15px 0;
}

.etm-team-stat:last-child {
    border-bottom: 0;
}

.etm-team-stat div {
    display: flex;
    align-items: center;
    gap: 10px;
}

.etm-team-stat .dashicons {
    color: #2271b1;
}

.etm-box-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.etm-box-heading h2 {
    margin-bottom: 18px;
}

.etm-deadline-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 13px 0;
    border-bottom: 1px solid #eee;
}

.etm-deadline-item:last-child {
    border-bottom: none;
}

.etm-deadline-item small {
    display: block;
    color: #777;
    margin-top: 5px;
}

.etm-deadline-date {
    color: #d63638;
    font-weight: 600;
    white-space: nowrap;
}

.etm-activity-item {
    display: flex;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
}

.etm-activity-item:last-child {
    border-bottom: none;
}

.etm-activity-icon {
    width: 38px;
    height: 38px;
    background: #e5f0ff;
    color: #2271b1;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    flex-shrink: 0;
}

.etm-activity-item p {
    margin: 5px 0;
}

.etm-activity-item small {
    display: block;
    color: #777;
    margin-top: 5px;
}

@media(max-width: 1100px) {
    .etm-dashboard-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 782px) {
    .etm-dashboard-grid {
        grid-template-columns: 1fr;
    }

    .etm-dashboard-stats {
        grid-template-columns: 1fr;
    }

    .etm-dashboard-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .etm-dashboard-actions {
        flex-wrap: wrap;
    }

    .etm-dashboard-box {
        overflow-x: auto;
    }
}

</style>
