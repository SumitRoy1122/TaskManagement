
<?php

if (!defined('ABSPATH')) {
    exit;
}

class ETM_Notifications
{
    public static function task_assigned($task_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'etm_tasks';

        $task = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d",
                $task_id
            )
        );

        if (!$task) {
            return;
        }

        $employee = get_user_by(
            'id',
            $task->assigned_to
        );

        if (!$employee) {
            return;
        }

        $subject = 'New Task Assigned';

        $message = "
            Hello {$employee->display_name},

            A new task has been assigned to you.

            Task: {$task->title}
            Priority: {$task->priority}
            Deadline: {$task->due_date}

            Please log in to your employee dashboard.
        ";

        wp_mail(
            $employee->user_email,
            $subject,
            $message
        );
    }

    public static function init()
    {
        // Register notification hooks here.
    }
}
