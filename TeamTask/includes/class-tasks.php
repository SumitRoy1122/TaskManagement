
<?php
if (!defined('ABSPATH')) {
    exit;
}

class ETM_Tasks
{
    public static function init()
    {
        add_action('admin_post_etm_create_task', [
            __CLASS__,
            'create_task'
        ]);
    }

    public static function create_task()
    {
        if (!current_user_can('etm_create_tasks')) {
            wp_die('Permission denied.');
        }

        check_admin_referer('etm_create_task');

        global $wpdb;

        $table = $wpdb->prefix . 'etm_tasks';

        $title = sanitize_text_field(
            wp_unslash($_POST['title'] ?? '')
        );

        $description = sanitize_textarea_field(
            wp_unslash($_POST['description'] ?? '')
        );

        $assigned_to = absint(
            $_POST['assigned_to'] ?? 0
        );

        $priority = sanitize_key(
            $_POST['priority'] ?? 'medium'
        );

        $allowed_priorities = [
            'low',
            'medium',
            'high',
            'urgent'
        ];

        if (!$title || !$assigned_to) {
            wp_die('Task title and employee are required.');
        }

        $employee = get_user_by('id', $assigned_to);

        if (!$employee || !in_array(
            'etm_employee',
            (array) $employee->roles,
            true
        )) {
            wp_die('Invalid employee.');
        }

        if (!in_array($priority, $allowed_priorities, true)) {
            wp_die('Invalid priority.');
        }

        $result = $wpdb->insert(
            $table,
            [
                'title' => $title,
                'description' => $description,
                'assigned_to' => $assigned_to,
                'created_by' => get_current_user_id(),
                'priority' => $priority,
                'status' => 'pending',
                'created_at' => current_time('mysql')
            ],
            [
                '%s',
                '%s',
                '%d',
                '%d',
                '%s',
                '%s',
                '%s'
            ]
        );

        if ($result === false) {
            wp_die('Unable to create task.');
        }

        $task_id = $wpdb->insert_id;

        ETM_Notifications::task_assigned($task_id);

        wp_safe_redirect(
            admin_url('admin.php?page=etm-tasks&created=1')
        );

        exit;
    }
}
