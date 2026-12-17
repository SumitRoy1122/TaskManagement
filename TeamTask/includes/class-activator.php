
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin Activator Class
 *
 * Creates database tables and initializes
 * default roles when the plugin is activated.
 */

class ETM_Activator
{
    /**
     * Activate plugin
     */
    public static function activate()
    {
        self::create_database_tables();
        self::create_custom_roles();

        // Store plugin version
        update_option('etm_plugin_version', '1.0.0');

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Create custom database tables
     */
    private static function create_database_tables()
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $tasks_table = $wpdb->prefix . 'etm_tasks';
        $time_logs_table = $wpdb->prefix . 'etm_time_logs';
        $activity_table = $wpdb->prefix . 'etm_activity';
        $comments_table = $wpdb->prefix . 'etm_comments';

        // Tasks table
        $sql_tasks = "CREATE TABLE $tasks_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            description LONGTEXT NULL,
            assigned_to BIGINT UNSIGNED NOT NULL,
            assigned_by BIGINT UNSIGNED NOT NULL,
            status VARCHAR(50) DEFAULT 'pending',
            priority VARCHAR(50) DEFAULT 'medium',
            start_date DATETIME NULL,
            due_date DATETIME NULL,
            completed_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY assigned_to (assigned_to),
            KEY assigned_by (assigned_by),
            KEY status (status),
            KEY priority (priority)
        ) $charset_collate;";

        // Time tracking table
        $sql_time_logs = "CREATE TABLE $time_logs_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            task_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NULL,
            duration INT DEFAULT 0,
            description TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY task_id (task_id),
            KEY user_id (user_id)
        ) $charset_collate;";

        // Activity table
        $sql_activity = "CREATE TABLE $activity_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            task_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            activity_type VARCHAR(100) NOT NULL,
            description TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY task_id (task_id),
            KEY user_id (user_id),
            KEY activity_type (activity_type)
        ) $charset_collate;";

        // Comments table
        $sql_comments = "CREATE TABLE $comments_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            task_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            comment LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY task_id (task_id),
            KEY user_id (user_id)
        ) $charset_collate;";

        // Execute table creation
        dbDelta($sql_tasks);
        dbDelta($sql_time_logs);
        dbDelta($sql_activity);
        dbDelta($sql_comments);
    }

    /**
     * Create custom user roles
     */
    private static function create_custom_roles()
    {
        // Manager role
        add_role(
            'etm_manager',
            'Task Manager',
            array(
                'read' => true,
                'edit_posts' => true,
                'upload_files' => true,
                'etm_manage_tasks' => true,
                'etm_view_reports' => true,
                'etm_manage_employees' => true,
            )
        );

        // Employee role
        add_role(
            'etm_employee',
            'Task Employee',
            array(
                'read' => true,
                'etm_view_own_tasks' => true,
                'etm_update_own_tasks' => true,
                'etm_track_time' => true,
                'etm_comment_tasks' => true,
            )
        );

        // Administrator capabilities
        $admin = get_role('administrator');

        if ($admin) {
            $admin->add_cap('etm_manage_tasks');
            $admin->add_cap('etm_view_reports');
            $admin->add_cap('etm_manage_employees');
            $admin->add_cap('etm_view_own_tasks');
            $admin->add_cap('etm_update_own_tasks');
            $admin->add_cap('etm_track_time');
            $admin->add_cap('etm_comment_tasks');
        }
    }
}
