
<?php
/**
 * Employee My Reports
 * File: public/my-reports.php
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    echo '<div class="alert alert-warning">Please log in to view your reports.</div>';
    return;
}

if (!current_user_can('etm_view_own_reports')) {
    echo '<div class="alert alert-danger">You do not have permission to view reports.</div>';
    return;
}

global $wpdb;

$user_id = get_current_user_id();

$tasks_table = $wpdb->prefix . 'etm_tasks';
$time_table  = $wpdb->prefix . 'etm_time_logs';

// Date filters
$today = current_time('Y-m-d');

$default_start = wp_date(
    'Y-m-01',
    current_time('timestamp')
);

$start_date = isset($_GET['start_date'])
    ? sanitize_text_field(wp_unslash($_GET['start_date']))
    : $default_start;

$end_date = isset($_GET['end_date'])
    ? sanitize_text_field(wp_unslash($_GET['end_date']))
    : $today;

// Strict date validation
$is_valid_date = static function ($date) {
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
};

if (
    !$is_valid_date($start_date) ||
    !$is_valid_date($end_date) ||
    $start_date > $end_date
) {
    $start_date = $default_start;
    $end_date = $today;
}

// Task statistics for the logged-in employee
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
    WHERE assigned_to = %d
";

$stats = $wpdb->get_row(
    $wpdb->prepare($stats_sql, $today, $user_id)
);

if (!$stats) {
    $stats = (object) [
        'total_tasks' => 0,
        'pending_tasks' => 0,
        'in_progress_tasks' => 0,
        'on_hold_tasks' => 0,
        'review_tasks' => 0,
        'completed_tasks' => 0,
        'overdue_tasks' => 0,
    ];
}

$total_tasks = (int) $stats->total_tasks;
$completed_tasks = (int) $stats->completed_tasks;

$completion_percentage = $total_tasks > 0
    ? round(($completed_tasks / $total_tasks) * 100, 1)
    : 0;

// Total saved time in selected date range.
// Uses start_time for the date filter.
$time_sql = "
    SELECT COALESCE(SUM(duration), 0)
    FROM {$time_table}
    WHERE user_id = %d
    AND start_time >= %s
    AND start_time < %s
";

$range_end = (new DateTimeImmutable($end_date))
    ->modify('+1 day')
    ->format('Y-m-d');

$total_seconds = (int) $wpdb->get_var(
    $wpdb->prepare(
        $time_sql,
        $user_id,
        $start_date . ' 00:00:00',
        $range_end . ' 00:00:00'
    )
);

$total_hours = round($total_seconds / 3600, 2);

// Date-wise working hours
$datewise_sql = "
    SELECT
        DATE(start_time) AS work_date,
        SUM(duration) AS total_seconds
    FROM {$time_table}
    WHERE user_id = %d
    AND start_time >= %s
    AND start_time < %s
    GROUP BY DATE(start_time)
    ORDER BY work_date ASC
";

$datewise_reports = $wpdb->get_results(
    $wpdb->prepare(
        $datewise_sql,
        $user_id,
        $start_date . ' 00:00:00',
        $range_end . ' 00:00:00'
    )
);

// Task-wise working hours
$taskwise_sql = "
    SELECT
        t.id,
        t.title,
        t.status,
        COALESCE(SUM(tl.duration), 0) AS total_seconds
    FROM {$tasks_table} t
    LEFT JOIN {$time_table} tl
        ON tl.task_id = t.id
        AND tl.user_id = %d
        AND tl.start_time >= %s
        AND tl.start_time < %s
    WHERE t.assigned_to = %d
    GROUP BY t.id, t.title, t.status
    ORDER BY total_seconds DESC, t.id DESC
";

$taskwise_reports = $wpdb->get_results(
    $wpdb->prepare(
        $taskwise_sql,
        $user_id,
        $start_date . ' 00:00:00',
        $range_end . ' 00:00:00',
        $user_id
    )
);

// Format seconds as hours and minutes
$format_duration = static function ($seconds) {
    $seconds = max(0, (int) $seconds);

    $hours = (int) floor($seconds / 3600);
    $minutes = (int) floor(($seconds % 3600) / 60);

    return sprintf('%02d:%02d', $hours, $minutes);
};

// Chart data
$chart_labels = [];
$chart_hours = [];

foreach ($datewise_reports as $report) {
    $chart_labels[] = mysql2date(
        get_option('date_format'),
        $report->work_date
    );

    $chart_hours[] = round(
        (int) $report->total_seconds / 3600,
        2
    );
}

$chart_status_labels = [
    'Pending',
    'In Progress',
    'On Hold',
    'Review',
    'Completed'
];

$chart_status_values = [
    (int) $stats->pending_tasks,
    (int) $stats->in_progress_tasks,
    (int) $stats->on_hold_tasks,
    (int) $stats->review_tasks,
    (int) $stats->completed_tasks
];

?>

<div class="container-fluid etm-my-reports">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <div>
            <h2>My Work Reports</h2>
            <p class="text-muted mb-0">
                Track your task performance and working hours.
            </p>
        </div>

        <span class="badge bg-primary p-2">
            <?php echo esc_html(wp_get_current_user()->display_name); ?>
        </span>

    </div>

    <!-- Date Filter -->
    <div class="card mb-4">

        <div class="card-body">

            <form method="get" class="row g-3">

                <?php
                // Preserve the shortcode page's other query parameters.
                foreach ($_GET as $key => $value) {
                    if (
                        in_array($key, ['start_date', 'end_date'], true) ||
                        !is_scalar($value)
                    ) {
                        continue;
                    }

                    echo '<input type="hidden" name="' .
                        esc_attr(sanitize_key($key)) .
                        '" value="' .
                        esc_attr(sanitize_text_field(wp_unslash($value))) .
                        '">';
                }
                ?>

                <div class="col-md-4">

                    <label class="form-label">Start Date</label>

                    <input
                        type="date"
                        name="start_date"
                        class="form-control"
                        value="<?php echo esc_attr($start_date); ?>"
                        required
                    >

                </div>

                <div class="col-md-4">

                    <label class="form-label">End Date</label>

                    <input
                        type="date"
                        name="end_date"
                        class="form-control"
                        value="<?php echo esc_attr($end_date); ?>"
                        required
                    >

                </div>

                <div class="col-md-4 d-flex align-items-end gap-2">

                    <button type="submit" class="btn btn-primary">
                        Generate Report
                    </button>

                    <a
                        href="<?php echo esc_url(remove_query_arg([
                            'start_date',
                            'end_date'
                        ])); ?>"
                        class="btn btn-outline-secondary"
                    >
                        Reset
                    </a>

                </div>

            </form>

        </div>

    </div>

    <!-- Task Statistics -->
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
            <div class="card etm-report-card">
                <div class="card-body">
                    <h6>Total Tasks</h6>
                    <h3><?php echo esc_html($total_tasks); ?></h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card etm-report-card">
                <div class="card-body">
                    <h6>Pending Tasks</h6>
                    <h3 class="text-warning">
                        <?php echo esc_html((int) $stats->pending_tasks); ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card etm-report-card">
                <div class="card-body">
                    <h6>Completed Tasks</h6>
                    <h3 class="text-success">
                        <?php echo esc_html($completed_tasks); ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card etm-report-card">
                <div class="card-body">
                    <h6>Overdue Tasks</h6>
                    <h3 class="text-danger">
                        <?php echo esc_html((int) $stats->overdue_tasks); ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Working Hours and Completion -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">

            <div class="card etm-report-card h-100">

                <div class="card-body">

                    <h6>Total Working Hours</h6>

                    <h2 class="text-primary">
                        <?php echo esc_html(number_format($total_hours, 2)); ?>
                        <small class="fs-6">Hours</small>
                    </h2>

                    <p class="text-muted mb-0">
                        Period:
                        <?php echo esc_html($start_date); ?>
                        to
                        <?php echo esc_html($end_date); ?>
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-6">

            <div class="card etm-report-card h-100">

                <div class="card-body">

                    <h6>Task Completion Rate</h6>

                    <h2 class="text-success">
                        <?php echo esc_html($completion_percentage); ?>%
                    </h2>

                    <div class="progress" style="height: 12px;">

                        <div
                            class="progress-bar bg-success"
                            role="progressbar"
                            style="width: <?php echo esc_attr($completion_percentage); ?>%;"
                            aria-valuenow="<?php echo esc_attr($completion_percentage); ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        ></div>

                    </div>

                    <small class="text-muted">
                        <?php echo esc_html($completed_tasks); ?>
                        completed out of
                        <?php echo esc_html($total_tasks); ?>
                        tasks
                    </small>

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
                    <canvas id="etmEmployeeStatusChart"></canvas>
                </div>

            </div>

        </div>

        <div class="col-lg-6">

            <div class="card h-100">

                <div class="card-header bg-white">
                    <h5 class="mb-0">Daily Working Hours</h5>
                </div>

                <div class="card-body">
                    <canvas id="etmEmployeeHoursChart"></canvas>
                </div>

            </div>

        </div>

    </div>

    <!-- Task-wise Report -->
    <div class="card mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Task-wise Working Hours</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Status</th>
                            <th>Working Hours</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!empty($taskwise_reports)) : ?>

                        <?php foreach ($taskwise_reports as $task) : ?>

                            <tr>

                                <td>
                                    <?php echo esc_html($task->title); ?>
                                </td>

                                <td>
                                    <?php
                                    $task_status_labels = [
                                        'pending' => 'Pending',
                                        'in_progress' => 'In Progress',
                                        'on_hold' => 'On Hold',
                                        'review' => 'Review',
                                        'completed' => 'Completed'
                                    ];

                                    echo esc_html(
                                        $task_status_labels[$task->status]
                                            ?? ucfirst($task->status)
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $format_duration($task->total_seconds)
                                    );
                                    ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="3" class="text-center">
                                No task records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Daily Report -->
    <div class="card">

        <div class="card-header bg-white">
            <h5 class="mb-0">Daily Working Hours Report</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Total Working Time</th>
                            <th>Hours</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!empty($datewise_reports)) : ?>

                        <?php foreach ($datewise_reports as $report) : ?>

                            <tr>

                                <td>
                                    <?php
                                    echo esc_html(
                                        mysql2date(
                                            get_option('date_format'),
                                            $report->work_date
                                        )
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $format_duration($report->total_seconds)
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo esc_html(
                                        number_format(
                                            (int) $report->total_seconds / 3600,
                                            2
                                        )
                                    );
                                    ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="3" class="text-center">
                                No working hours recorded for this period.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- Chart.js -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not loaded.');
        return;
    }

    const statusCanvas = document.getElementById('etmEmployeeStatusChart');
    const hoursCanvas = document.getElementById('etmEmployeeHoursChart');

    const statusLabels = <?php echo wp_json_encode($chart_status_labels); ?>;
    const statusValues = <?php echo wp_json_encode($chart_status_values); ?>;

    const dateLabels = <?php echo wp_json_encode($chart_labels); ?>;
    const hoursValues = <?php echo wp_json_encode($chart_hours); ?>;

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

    if (hoursCanvas) {
        new Chart(hoursCanvas, {
            type: 'bar',
            data: {
                labels: dateLabels,
                datasets: [{
                    label: 'Working Hours',
                    data: hoursValues
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Hours'
                        }
                    }
                }
            }
        });
    }

});
</script>
