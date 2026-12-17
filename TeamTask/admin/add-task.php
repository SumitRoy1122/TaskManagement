
<?php

if (!defined('ABSPATH')) {
    exit;
}

// Allow Administrator and authorized Managers
if (
    !current_user_can('manage_options') &&
    !current_user_can('etm_create_tasks')
) {
    wp_die('Sorry, you are not allowed to access this page.');
}

global $wpdb;

$table = $wpdb->prefix . 'etm_tasks';

$message = '';
$error = '';

// Process task submission
if (
    isset($_POST['etm_add_task']) &&
    isset($_POST['etm_task_nonce'])
) {

    if (!wp_verify_nonce(
        sanitize_text_field(wp_unslash($_POST['etm_task_nonce'])),
        'etm_add_task_action'
    )) {
        wp_die('Security verification failed.');
    }

    if (
        !current_user_can('manage_options') &&
        !current_user_can('etm_create_tasks')
    ) {
        wp_die('Permission denied.');
    }

    $title = isset($_POST['task_title'])
        ? sanitize_text_field(wp_unslash($_POST['task_title']))
        : '';

    $description = isset($_POST['task_description'])
        ? sanitize_textarea_field(wp_unslash($_POST['task_description']))
        : '';

    $assigned_to = isset($_POST['assigned_to'])
        ? absint($_POST['assigned_to'])
        : 0;

    $priority = isset($_POST['priority'])
        ? sanitize_text_field(wp_unslash($_POST['priority']))
        : 'medium';

    $status = isset($_POST['status'])
        ? sanitize_text_field(wp_unslash($_POST['status']))
        : 'pending';

    $start_date = isset($_POST['start_date'])
        ? sanitize_text_field(wp_unslash($_POST['start_date']))
        : '';

    $deadline = isset($_POST['deadline'])
        ? sanitize_text_field(wp_unslash($_POST['deadline']))
        : '';

    $allowed_priorities = array('low', 'medium', 'high', 'urgent');
    $allowed_statuses = array('pending', 'in_progress', 'completed');

    // Validate input
    if (empty($title)) {

        $error = 'Task title is required.';

    } elseif (!in_array($priority, $allowed_priorities, true)) {

        $error = 'Invalid task priority.';

    } elseif (!in_array($status, $allowed_statuses, true)) {

        $error = 'Invalid task status.';

    } elseif (!$assigned_to || !get_userdata($assigned_to)) {

        $error = 'Please select a valid employee.';

    } elseif (
        !empty($start_date) &&
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)
    ) {

        $error = 'Invalid start date.';

    } elseif (
        !empty($deadline) &&
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)
    ) {

        $error = 'Invalid deadline.';

    } elseif (
        !empty($start_date) &&
        !empty($deadline) &&
        $deadline < $start_date
    ) {

        $error = 'Deadline cannot be before the start date.';

    } else {

        $inserted = $wpdb->insert(
            $table,
            array(
                'title'            => $title,
                'description'      => $description,
                'assigned_to'      => $assigned_to,
                'assigned_by'      => get_current_user_id(),
                'priority'         => $priority,
                'status'           => $status,
                'start_date'       => $start_date ?: null,
                'due_date'         => $deadline ?: null,
                'created_at'       => current_time('mysql')
            )
        );

        if ($inserted) {

            $message = 'Task added successfully!';

        } else {

            $error = 'Unable to save task: ' . $wpdb->last_error;
        }
    }
}

// Get employees
$employees = get_users(array(
    'orderby' => 'display_name',
    'order'   => 'ASC',
    'fields'  => array('ID', 'display_name', 'user_email')
));

?>

<div class="wrap etm-tasks-container">

    <h1>Add New Task</h1>

    <?php if ($message) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html($message); ?></p>
        </div>
    <?php endif; ?>

    <?php if ($error) : ?>
        <div class="notice notice-error">
            <p><?php echo esc_html($error); ?></p>
        </div>
    <?php endif; ?>

    <div class="etm-task-form-wrapper">

        <form method="post">

            <?php wp_nonce_field(
                'etm_add_task_action',
                'etm_task_nonce'
            ); ?>

            <table class="form-table">

                <tr>
                    <th>
                        <label for="task_title">Task Title</label>
                    </th>
                    <td>
                        <input
                            type="text"
                            name="task_title"
                            id="task_title"
                            class="regular-text"
                            required
                        >
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="task_description">Description</label>
                    </th>
                    <td>
                        <textarea
                            name="task_description"
                            id="task_description"
                            rows="5"
                            class="large-text"
                        ></textarea>
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="assigned_to">Assign Employee</label>
                    </th>
                    <td>
                        <select name="assigned_to" id="assigned_to" required>
                            <option value="">Select Employee</option>

                            <?php foreach ($employees as $employee) : ?>
                                <option value="<?php echo esc_attr($employee->ID); ?>">
                                    <?php
                                    echo esc_html(
                                        $employee->display_name .
                                        ' (' . $employee->user_email . ')'
                                    );
                                    ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="priority">Priority</label>
                    </th>
                    <td>
                        <select name="priority" id="priority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="status">Task Status</label>
                    </th>
                    <td>
                        <select name="status" id="status">
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="start_date">Start Date</label>
                    </th>
                    <td>
                        <input
                            type="date"
                            name="start_date"
                            id="start_date"
                        >
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="deadline">Deadline</label>
                    </th>
                    <td>
                        <input
                            type="date"
                            name="deadline"
                            id="deadline"
                        >
                    </td>
                </tr>

            </table>

            <p>
                <button
                    type="submit"
                    name="etm_add_task"
                    class="button button-primary button-large"
                >
                    Add Task
                </button>
            </p>

        </form>

    </div>

</div>
