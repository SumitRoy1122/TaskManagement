
<?php
/**
 * Employee Task Manager - Frontend Dashboard
 * File: public/dashboard.php
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    echo '<div class="alert alert-warning">Please log in to access your dashboard.</div>';
    return;
}

global $wpdb;

$current_user_id = get_current_user_id();
$current_user = wp_get_current_user();

$tasks_table = $wpdb->prefix . 'etm_tasks';
$time_table  = $wpdb->prefix . 'etm_time_logs';

$is_admin = current_user_can('etm_manage_tasks');
$is_manager = current_user_can('etm_view_team_tasks');
$is_employee = current_user_can('etm_view_own_tasks');

// Determine the scope of dashboard data.
if ($is_admin) {
    $scope_sql = '1=1';
    $scope_params = [];
} elseif ($is_manager) {
    // Current implementation: tasks created by this manager.
    // Replace with team membership logic if your plugin supports teams.
    $scope_sql = 'created_by = %d';
    $scope_params = [$current_user_id];
} else {
    $scope_sql = 'assigned_to = %d';
    $scope_params = [$current_user_id];
}

// Task statistics
$stats_sql = "
    SELECT
        COUNT(*) AS total_tasks,
        COALESCE(SUM(status = 'pending'), 0) AS pending_tasks,
        COALESCE(SUM(status = 'in_progress'), 0) AS in_progress_tasks,
        COALESCE(SUM(status = 'on_hold'), 0) AS on_hold_tasks,
        COALESCE(SUM(status = 'review'), 0) AS review_tasks,
        COALESCE(SUM(status = 'completed'), 0) AS completed_tasks,
        COALESCE(SUM(
            status != 'completed'
            AND due_date IS NOT NULL
            AND due_date != '0000-00-00'
            AND due_date < %s
        ), 0) AS overdue_tasks
    FROM {$tasks_table}
    WHERE {$scope_sql}
";

$stats_params = array_merge(
    [current_time('Y-m-d')],
    $scope_params
);

$stats = $wpdb->get_row(
    $wpdb->prepare($stats_sql, $stats_params)
);

if (!$stats) {
    $stats = (object) [
        'total_tasks' => 0,
        'pending_tasks' => 0,
        'in_progress_tasks' => 0,
        'on_hold_tasks' => 0,
        'review_tasks' => 0,
        'completed_tasks' => 0,
        'overdue_tasks' => 0
    ];
}

$total_tasks = (int) $stats->total_tasks;
$completed_tasks = (int) $stats->completed_tasks;

$completion_rate = $total_tasks > 0
    ? round(($completed_tasks / $total_tasks) * 100, 1)
    : 0;

// Recent tasks
$recent_sql = "
    SELECT *
    FROM {$tasks_table}
    WHERE {$scope_sql}
    ORDER BY created_at DESC, id DESC
    LIMIT 8
";

$recent_tasks = $wpdb->get_results(
    $wpdb->prepare($recent_sql, $scope_params)
);

// Upcoming deadlines
$upcoming_sql = "
    SELECT id, title, status, priority, due_date
    FROM {$tasks_table}
    WHERE {$scope_sql}
    AND status != 'completed'
    AND due_date IS NOT NULL
    AND due_date != '0000-00-00'
    AND due_date >= %s
    ORDER BY due_date ASC
    LIMIT 5
";

$upcoming_params = array_merge(
    $scope_params,
    [current_time('Y-m-d')]
);

$upcoming_tasks = $wpdb->get_results(
    $wpdb->prepare($upcoming_sql, $upcoming_params)
);

// Task-wise status chart
$status_labels = [
    'Pending',
    'In Progress',
    'On Hold',
    'Review',
    'Completed'
];

$status_values = [
    (int) $stats->pending_tasks,
    (int) $stats->in_progress_tasks,
    (int) $stats->on_hold_tasks,
    (int) $stats->review_tasks,
    (int) $stats->completed_tasks
];

// Priority statistics
$priority_sql = "
    SELECT
        priority,
        COUNT(*) AS total
    FROM {$tasks_table}
    WHERE {$scope_sql}
    GROUP BY priority
";

$priority_results = $wpdb->get_results(
    $wpdb->prepare($priority_sql, $scope_params)
);

$priority_labels = ['Low', 'Medium', 'High', 'Urgent'];
$priority_values = [0, 0, 0, 0];

$priority_map = [
    'low' => 0,
    'medium' => 1,
    'high' => 2,
    'urgent' => 3
];

foreach ($priority_results as $priority_row) {
    if (isset($priority_map[$priority_row->priority])) {
        $index = $priority_map[$priority_row->priority];
        $priority_values[$index] = (int) $priority_row->total;
    }
}

// Working hours for the current user
$working_seconds = (int) $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COALESCE(SUM(duration), 0)
         FROM {$time_table}
         WHERE user_id = %d
         AND start_time >= %s
         AND start_time < %s",
        $current_user_id,
        current_time('Y-m-01') . ' 00:00:00',
        wp_date(
            'Y-m-d',
            strtotime(current_time('Y-m-01') . ' +1 month')
        ) . ' 00:00:00'
    )
);

$working_hours = round($working_seconds / 3600, 2);

// Status labels and Bootstrap colors
$status_labels_map = [
    'pending' => 'Pending',
    'in_progress' => 'In Progress',
    'on_hold' => 'On Hold',
    'review' => 'Under Review',
    'completed' => 'Completed'
];

$status_colors = [
    'pending' => 'warning',
    'in_progress' => 'primary',
    'on_hold' => 'secondary',
    'review' => 'info',
    'completed' => 'success'
];

$priority_colors = [
    'low' => 'success',
    'medium' => 'info',
    'high' => 'warning',
    'urgent' => 'danger'
];

// Links to frontend pages.
// Change these slugs if your WordPress page URLs differ.
$my_tasks_url = home_url('/my-tasks/');
$my_reports_url = home_url('/my-reports/');
$task_details_url = home_url('/task-details/');

?>

<div class="container-fluid etm-dashboard">

    <!-- Dashboard Header -->
    <div class="etm-dashboard-header mb-4">

        <div>
            <h2>
                Welcome, <?php echo esc_html($current_user->display_name); ?>!
            </h2>

            <p class="text-muted mb-0">
                Here is your task management overview.
            </p>
        </div>

        <div class="etm-dashboard-actions">

            <a href="<?php echo esc_url($my_tasks_url); ?>"
               class="btn btn-primary">
                <i class="bi bi-list-task"></i>
                My Tasks
            </a>

            <?php if (current_user_can('etm_view_own_reports')) : ?>

                <a href="<?php echo esc_url($my_reports_url); ?>"
                   class="btn btn-outline-primary">
                    My Reports
                </a>

            <?php endif; ?>

        </div>

    </div>

    <!-- User Role -->
    <div class="mb-4">

        <span class="badge bg-dark">
            <?php
            echo $is_admin
                ? 'Administrator'
                : ($is_manager ? 'Manager' : 'Employee');
            ?>
        </span>

        <span class="text-muted ms-2">
            <?php echo esc_html(current_time('F j, Y')); ?>
        </span>

    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">

            <div class="card etm-dashboard-card">

                <div class="card-body">

                    <div class="etm-card-icon bg-primary-subtle text-primary">
                        <i class="bi bi-list-task"></i>
                    </div>

                    <h6>Total Tasks</h6>

                    <h3>
                        <?php echo esc_html($total_tasks); ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-xl-3 col-md-6">

            <div class="card etm-dashboard-card">

                <div class="card-body">

                    <div class="etm-card-icon bg-warning-subtle text-warning">
                        <i class="bi bi-clock-history"></i>
                    </div>

                    <h6>Pending Tasks</h6>

                    <h3>
                        <?php echo esc_html((int) $stats->pending_tasks); ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-xl-3 col-md-6">

            <div class="card etm-dashboard-card">

                <div class="card-body">

                    <div class="etm-card-icon bg-info-subtle text-info">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>

                    <h6>In Progress</h6>

                    <h3>
                        <?php echo esc_html((int) $stats->in_progress_tasks); ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-xl-3 col-md-6">

            <div class="card etm-dashboard-card">

                <div class="card-body">

                    <div class="etm-card-icon bg-success-subtle text-success">
                        <i class="bi bi-check-circle"></i>
                    </div>

                    <h6>Completed</h6>

                    <h3>
                        <?php echo esc_html($completed_tasks); ?>
                    </h3>

                </div>

            </div>

        </div>

    </div>

    <!-- Secondary Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="card etm-dashboard-card">

                <div class="card-body">

                    <h6>Overdue Tasks</h6>

                    <h3 class="text-danger">
                        <?php echo esc_html((int) $stats->overdue_tasks); ?>
                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card etm-dashboard-card">

                <div class="card-body">

                    <h6>Completion Rate</h6>

                    <h3 class="text-success">
                        <?php echo esc_html($completion_rate); ?>%
                    </h3>

                    <div class="progress mt-2" style="height: 8px;">

                        <div
                            class="progress-bar bg-success"
                            style="width: <?php echo esc_attr($completion_rate); ?>%;"
                            role="progressbar"
                            aria-valuenow="<?php echo esc_attr($completion_rate); ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        ></div>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card etm-dashboard-card">

                <div class="card-body">

                    <h6>My Working Hours This Month</h6>

                    <h3 class="text-primary">
                        <?php echo esc_html(number_format($working_hours, 2)); ?>
                        <small class="fs-6">hrs</small>
                    </h3>

                </div>

            </div>

        </div>

    </div>

    <!-- Charts -->
    <div class="row g-3 mb-4">

        <div class="col-lg-6">

            <div class="card h-100">

                <div class="card-header bg-white">
                    <h5 class="mb-0">Task Status Overview</h5>
                </div>

                <div class="card-body">
                    <canvas id="etmDashboardStatusChart"></canvas>
                </div>

            </div>

        </div>

        <div class="col-lg-6">

            <div class="card h-100">

                <div class="card-header bg-white">
                    <h5 class="mb-0">Task Priority Overview</h5>
                </div>

                <div class="card-body">
                    <canvas id="etmDashboardPriorityChart"></canvas>
                </div>

            </div>

        </div>

    </div>

    <!-- Recent Tasks and Upcoming Deadlines -->
    <div class="row g-3">

        <div class="col-lg-8">

            <div class="card h-100">

                <div class="card-header bg-white d-flex justify-content-between">

                    <h5 class="mb-0">Recent Tasks</h5>

                    <a href="<?php echo esc_url($my_tasks_url); ?>">
                        View All
                    </a>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>
                                <tr>
                                    <th>Task</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Deadline</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if (!empty($recent_tasks)) : ?>

                                <?php foreach ($recent_tasks as $task) :

                                    $status = $task->status;
                                    $priority = $task->priority;

                                    $status_color = $status_colors[$status] ?? 'secondary';
                                    $priority_color = $priority_colors[$priority] ?? 'secondary';

                                    $details_url = add_query_arg(
                                        'task_id',
                                        absint($task->id),
                                        $task_details_url
                                    );

                                ?>

                                    <tr>

                                        <td>
                                            <strong>
                                                <?php echo esc_html($task->title); ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <span class="badge bg-<?php echo esc_attr($priority_color); ?>">
                                                <?php echo esc_html(ucfirst($priority)); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="badge bg-<?php echo esc_attr($status_color); ?>">
                                                <?php
                                                echo esc_html(
                                                    $status_labels_map[$status] ?? ucfirst($status)
                                                );
                                                ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php
                                            echo !empty($task->due_date)
                                                ? esc_html(
                                                    mysql2date(
                                                        get_option('date_format'),
                                                        $task->due_date
                                                    )
                                                )
                                                : '—';
                                            ?>
                                        </td>

                                        <td>
                                            <a
                                                href="<?php echo esc_url($details_url); ?>"
                                                class="btn btn-sm btn-outline-primary"
                                            >
                                                View
                                            </a>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else : ?>

                                <tr>
                                    <td colspan="5" class="text-center">
                                        No tasks available.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- Upcoming Deadlines -->
        <div class="col-lg-4">

            <div class="card h-100">

                <div class="card-header bg-white">
                    <h5 class="mb-0">Upcoming Deadlines</h5>
                </div>

                <div class="card-body">

                    <?php if (!empty($upcoming_tasks)) : ?>

                        <div class="etm-deadline-list">

                            <?php foreach ($upcoming_tasks as $task) : ?>

                                <div class="etm-deadline-item">

                                    <div>

                                        <strong>
                                            <?php echo esc_html($task->title); ?>
                                        </strong>

                                        <div class="text-muted small">
                                            <?php
                                            echo esc_html(
                                                mysql2date(
                                                    get_option('date_format'),
                                                    $task->due_date
                                                )
                                            );
                                            ?>
                                        </div>

                                    </div>

                                    <span class="badge bg-<?php
                                        echo esc_attr(
                                            $priority_colors[$task->priority] ?? 'secondary'
                                        );
                                    ?>">
                                        <?php echo esc_html(ucfirst($task->priority)); ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else : ?>

                        <div class="text-muted">
                            No upcoming deadlines.
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- Dashboard Charts -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not loaded.');
        return;
    }

    const statusCanvas = document.getElementById('etmDashboardStatusChart');
    const priorityCanvas = document.getElementById('etmDashboardPriorityChart');

    const statusLabels = <?php echo wp_json_encode($status_labels); ?>;
    const statusValues = <?php echo wp_json_encode($status_values); ?>;

    const priorityLabels = <?php echo wp_json_encode($priority_labels); ?>;
    const priorityValues = <?php echo wp_json_encode($priority_values); ?>;

    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusValues
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    if (priorityCanvas) {
        new Chart(priorityCanvas, {
            type: 'bar',
            data: {
                labels: priorityLabels,
                datasets: [{
                    label: 'Number of Tasks',
                    data: priorityValues
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }

});
</script>
