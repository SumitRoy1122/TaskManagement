
<?php
if (!defined('ABSPATH')) {
    exit;
}

// Permission check
if (!current_user_can('manage_options')) {
    wp_die('You do not have permission to access this page.');
}

// Default settings
$defaults = array(
    'company_name'          => get_bloginfo('name'),
    'company_email'         => get_option('admin_email'),
    'email_notifications'   => 1,
    'task_assigned_email'   => 1,
    'task_completed_email'  => 1,
    'task_updated_email'    => 1,
    'task_reminder_email'   => 1,
    'reminder_days'         => 1,
    'allow_employee_status' => 1,
    'allow_employee_timer'  => 1,
    'allow_employee_comment'=> 1,
    'date_format'           => 'd-m-Y',
    'time_format'           => '12',
    'tasks_per_page'        => 10,
);

$settings = get_option('etm_settings', array());

if (!is_array($settings)) {
    $settings = array();
}

$settings = wp_parse_args($settings, $defaults);

// Save settings
if (
    isset($_POST['etm_save_settings']) &&
    check_admin_referer('etm_save_settings_action', 'etm_settings_nonce')
) {
    $new_settings = array();

    $new_settings['company_name'] = isset($_POST['company_name'])
        ? sanitize_text_field(wp_unslash($_POST['company_name']))
        : '';

    $new_settings['company_email'] = isset($_POST['company_email'])
        ? sanitize_email(wp_unslash($_POST['company_email']))
        : '';

    $new_settings['email_notifications'] = isset($_POST['email_notifications']) ? 1 : 0;

    $new_settings['task_assigned_email'] = isset($_POST['task_assigned_email']) ? 1 : 0;

    $new_settings['task_completed_email'] = isset($_POST['task_completed_email']) ? 1 : 0;

    $new_settings['task_updated_email'] = isset($_POST['task_updated_email']) ? 1 : 0;

    $new_settings['task_reminder_email'] = isset($_POST['task_reminder_email']) ? 1 : 0;

    $new_settings['reminder_days'] = isset($_POST['reminder_days'])
        ? min(30, max(0, absint($_POST['reminder_days'])))
        : 1;

    $new_settings['allow_employee_status'] = isset($_POST['allow_employee_status']) ? 1 : 0;

    $new_settings['allow_employee_timer'] = isset($_POST['allow_employee_timer']) ? 1 : 0;

    $new_settings['allow_employee_comment'] = isset($_POST['allow_employee_comment']) ? 1 : 0;

    $allowed_date_formats = array('d-m-Y', 'Y-m-d', 'm/d/Y', 'd/m/Y');

    $date_format = isset($_POST['date_format'])
        ? sanitize_text_field(wp_unslash($_POST['date_format']))
        : 'd-m-Y';

    $new_settings['date_format'] = in_array($date_format, $allowed_date_formats, true)
        ? $date_format
        : 'd-m-Y';

    $time_format = isset($_POST['time_format'])
        ? sanitize_text_field(wp_unslash($_POST['time_format']))
        : '12';

    $new_settings['time_format'] = in_array($time_format, array('12', '24'), true)
        ? $time_format
        : '12';

    $new_settings['tasks_per_page'] = isset($_POST['tasks_per_page'])
        ? min(100, max(5, absint($_POST['tasks_per_page'])))
        : 10;

    update_option('etm_settings', $new_settings);

    $settings = wp_parse_args($new_settings, $defaults);

    echo '<div class="notice notice-success is-dismissible"><p>Settings saved successfully.</p></div>';
}

?>

<div class="wrap etm-settings">

    <h1>Employee Task Manager Settings</h1>

    <p>Configure your employee task management system.</p>

    <form method="post" action="">

        <?php wp_nonce_field('etm_save_settings_action', 'etm_settings_nonce'); ?>

        <!-- General Settings -->

        <div class="etm-settings-section">

            <h2>General Settings</h2>

            <table class="form-table">

                <tr>
                    <th>
                        <label for="company_name">Company Name</label>
                    </th>

                    <td>
                        <input
                            type="text"
                            id="company_name"
                            name="company_name"
                            class="regular-text"
                            value="<?php echo esc_attr($settings['company_name']); ?>"
                        >
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="company_email">Company Email</label>
                    </th>

                    <td>
                        <input
                            type="email"
                            id="company_email"
                            name="company_email"
                            class="regular-text"
                            value="<?php echo esc_attr($settings['company_email']); ?>"
                        >
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="tasks_per_page">Tasks Per Page</label>
                    </th>

                    <td>
                        <input
                            type="number"
                            id="tasks_per_page"
                            name="tasks_per_page"
                            min="5"
                            max="100"
                            value="<?php echo esc_attr($settings['tasks_per_page']); ?>"
                        >
                    </td>
                </tr>

            </table>

        </div>

        <!-- Email Settings -->

        <div class="etm-settings-section">

            <h2>Email Notification Settings</h2>

            <table class="form-table">

                <tr>
                    <th>Enable Email Notifications</th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="email_notifications"
                                value="1"
                                <?php checked($settings['email_notifications'], 1); ?>
                            >
                            Enable email notifications
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Task Assigned</th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="task_assigned_email"
                                value="1"
                                <?php checked($settings['task_assigned_email'], 1); ?>
                            >
                            Send email when a task is assigned
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Task Completed</th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="task_completed_email"
                                value="1"
                                <?php checked($settings['task_completed_email'], 1); ?>
                            >
                            Send email when a task is completed
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Task Updated</th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="task_updated_email"
                                value="1"
                                <?php checked($settings['task_updated_email'], 1); ?>
                            >
                            Send email when a task is updated
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Task Reminder</th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="task_reminder_email"
                                value="1"
                                <?php checked($settings['task_reminder_email'], 1); ?>
                            >
                            Enable task deadline reminders
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Reminder Days</th>

                    <td>
                        <input
                            type="number"
                            name="reminder_days"
                            min="0"
                            max="30"
                            value="<?php echo esc_attr($settings['reminder_days']); ?>"
                        >

                        <p class="description">
                            Number of days before the task deadline to send a reminder.
                            Set 0 for the deadline date.
                        </p>
                    </td>
                </tr>

            </table>

        </div>

        <!-- Employee Permissions -->

        <div class="etm-settings-section">

            <h2>Employee Permissions</h2>

            <table class="form-table">

                <tr>
                    <th>Update Task Status</th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="allow_employee_status"
                                value="1"
                                <?php checked($settings['allow_employee_status'], 1); ?>
                            >
                            Allow employees to update their task status
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Time Tracking</th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="allow_employee_timer"
                                value="1"
                                <?php checked($settings['allow_employee_timer'], 1); ?>
                            >
                            Allow employees to track working hours
                        </label>
                    </td>
                </tr>

                <tr>
                    <th>Task Comments</th>

                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="allow_employee_comment"
                                value="1"
                                <?php checked($settings['allow_employee_comment'], 1); ?>
                            >
                            Allow employees to comment on tasks
                        </label>
                    </td>
                </tr>

            </table>

        </div>

        <!-- Date and Time Settings -->

        <div class="etm-settings-section">

            <h2>Date & Time Settings</h2>

            <table class="form-table">

                <tr>
                    <th>
                        <label for="date_format">Date Format</label>
                    </th>

                    <td>
                        <select name="date_format" id="date_format">

                            <option value="d-m-Y" <?php selected($settings['date_format'], 'd-m-Y'); ?>>
                                DD-MM-YYYY
                            </option>

                            <option value="Y-m-d" <?php selected($settings['date_format'], 'Y-m-d'); ?>>
                                YYYY-MM-DD
                            </option>

                            <option value="m/d/Y" <?php selected($settings['date_format'], 'm/d/Y'); ?>>
                                MM/DD/YYYY
                            </option>

                            <option value="d/m/Y" <?php selected($settings['date_format'], 'd/m/Y'); ?>>
                                DD/MM/YYYY
                            </option>

                        </select>
                    </td>
                </tr>

                <tr>
                    <th>
                        <label for="time_format">Time Format</label>
                    </th>

                    <td>
                        <select name="time_format" id="time_format">

                            <option value="12" <?php selected($settings['time_format'], '12'); ?>>
                                12 Hour (AM/PM)
                            </option>

                            <option value="24" <?php selected($settings['time_format'], '24'); ?>>
                                24 Hour
                            </option>

                        </select>
                    </td>
                </tr>

            </table>

        </div>

        <!-- Save Button -->

        <p class="submit">

            <button
                type="submit"
                name="etm_save_settings"
                value="1"
                class="button button-primary button-large"
            >
                Save Settings
            </button>

        </p>

    </form>

</div>

<style>
.etm-settings {
    max-width: 1100px;
}

.etm-settings-section {
    background: #ffffff;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-top: 20px;
    padding: 20px 25px;
}

.etm-settings-section h2 {
    margin-top: 0;
    padding-bottom: 12px;
    border-bottom: 1px solid #eee;
}

.etm-settings-section .form-table th {
    width: 240px;
}

.etm-settings-section .form-table td {
    padding: 15px 10px;
}

.etm-settings .submit {
    margin-top: 20px;
}

@media(max-width: 782px) {
    .etm-settings-section .form-table th {
        width: auto;
    }
}
</style>
