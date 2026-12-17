
<?php

if (!defined('ABSPATH')) {
    exit;
}

class ETM_Database
{
    public static function activate()
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();

        $tasks = $wpdb->prefix . 'etm_tasks';
        $logs = $wpdb->prefix . 'etm_time_logs';
        $activity = $wpdb->prefix . 'etm_activity';
        $comments = $wpdb->prefix . 'etm_comments';

        $sql1 = "CREATE TABLE $tasks (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description longtext,
            assigned_to bigint(20) unsigned NOT NULL,
            created_by bigint(20) unsigned NOT NULL,
            priority varchar(20) DEFAULT 'medium',
            status varchar(30) DEFAULT 'pending',
            start_date datetime DEFAULT NULL,
            due_date datetime DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY assigned_to (assigned_to),
            KEY status (status),
            KEY due_date (due_date)
        ) $charset;";

        $sql2 = "CREATE TABLE $logs (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            task_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            start_time datetime NOT NULL,
            end_time datetime DEFAULT NULL,
            duration int unsigned DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY task_id (task_id),
            KEY user_id (user_id)
        ) $charset;";

        $sql3 = "CREATE TABLE $activity (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            task_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            action varchar(100) NOT NULL,
            details longtext,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY task_id (task_id)
        ) $charset;";

        $sql4 = "CREATE TABLE $comments (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            task_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            comment longtext NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY task_id (task_id)
        ) $charset;";

        dbDelta($sql1);
        dbDelta($sql2);
        dbDelta($sql3);
        dbDelta($sql4);

        ETM_Roles::create_roles();

        update_option('etm_db_version', ETM_VERSION);
    }

    public static function deactivate()
    {
        // Keep employee data when the plugin is deactivated.
        // Remove scheduled events if required.
    }
}
