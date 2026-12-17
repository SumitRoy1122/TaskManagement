
<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('etm_view_reports')) {
    wp_die('Permission denied.');
}

$stats = ETM_Reports::get_dashboard_stats();

$employees = ETM_Reports::get_employee_reports();

$completion = ETM_Reports::get_completion_percentage();

?>

<div class="wrap">

    <h1>Employee Reports</h1>

    <div class="etm-report-cards">

        <div class="etm-card">
            <h3>Total Tasks</h3>
            <h2><?php echo esc_html($stats['total_tasks']); ?></h2>
        </div>

        <div class="etm-card">
            <h3>Pending Tasks</h3>
            <h2><?php echo esc_html($stats['pending_tasks']); ?></h2>
        </div>

        <div class="etm-card">
            <h3>In Progress</h3>
            <h2><?php echo esc_html($stats['in_progress']); ?></h2>
        </div>

        <div class="etm-card">
            <h3>Completed Tasks</h3>
            <h2><?php echo esc_html($stats['completed']); ?></h2>
        </div>

        <div class="etm-card">
            <h3>Overdue Tasks</h3>
            <h2><?php echo esc_html($stats['overdue']); ?></h2>
        </div>

        <div class="etm-card">
            <h3>Total Employees</h3>
            <h2><?php echo esc_html($stats['total_employees']); ?></h2>
        </div>

    </div>

    <h2>Task Completion Rate</h2>

    <h3>
        <?php echo esc_html($completion); ?>%
    </h3>

    <h2>Employee Performance</h2>

    <table class="widefat striped">

        <thead>
            <tr>
                <th>Employee</th>
                <th>Total Tasks</th>
                <th>Pending</th>
                <th>In Progress</th>
                <th>Completed</th>
                <th>Overdue</th>
                <th>Working Hours</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($employees): ?>

            <?php foreach ($employees as $employee): ?>

                <tr>

                    <td>
                        <?php echo esc_html($employee->employee_name); ?>
                    </td>

                    <td>
                        <?php echo esc_html($employee->total_tasks); ?>
                    </td>

                    <td>
                        <?php echo esc_html($employee->pending_tasks); ?>
                    </td>

                    <td>
                        <?php echo esc_html($employee->in_progress_tasks); ?>
                    </td>

                    <td>
                        <?php echo esc_html($employee->completed_tasks); ?>
                    </td>

                    <td>
                        <?php echo esc_html($employee->overdue_tasks); ?>
                    </td>

                    <td>
                        <?php
                        echo esc_html(
                            round($employee->total_seconds / 3600, 2)
                        );
                        ?> Hours
                    </td>

                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="7">No employee reports available.</td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</div>
