<?php

if (!defined('ABSPATH')) {
    exit;
}

class ETM_Admin_Menu
{
    public static function init()
    {
        add_action('admin_menu', [
            __CLASS__,
            'register_menu'
        ]);
    }

    /*public static function register_menu()
    {
        add_menu_page(
            'Task Management',
            'Task Manager',
            'etm_manage_tasks',
            'etm-dashboard',
            [__CLASS__, 'dashboard'],
            'dashicons-clipboard',
            25
        );

        add_submenu_page(
            'etm-dashboard',
            'All Tasks',
            'All Tasks',
            'etm_manage_tasks',
            'etm-tasks',
            [__CLASS__, 'tasks']
        );

        add_submenu_page(
            'etm-dashboard',
            'Employees',
            'Employees',
            'etm_manage_tasks',
            'etm-employees',
            [__CLASS__, 'employees']
        );

        add_submenu_page(
            'etm-dashboard',
            'Reports',
            'Reports',
            'etm_view_reports',
            'etm-reports',
            [__CLASS__, 'reports']
        );

        add_submenu_page(
            'etm-dashboard',
            'Settings',
            'Settings',
            'etm_manage_settings',
            'etm-settings',
            [__CLASS__, 'settings']
        );
    }*/


    public static function register_menu() {

    add_menu_page(
        'Employee Task Management',
        'Task Manager',
        'manage_options',
        'etm-dashboard',
        array(__CLASS__, 'dashboard_page'),
        'dashicons-clipboard',
        25
    );

    add_submenu_page(
        'etm-dashboard',
        'Tasks',
        'Tasks',
        'manage_options',
        'etm-tasks',
        array(__CLASS__, 'tasks_page')
    );

    add_submenu_page(
        'etm-dashboard',
        'Employees',
        'Employees',
        'manage_options',
        'etm-employees',
        array(__CLASS__, 'employees_page')
    );

    add_submenu_page(
        'etm-dashboard',
        'Reports',
        'Reports',
        'manage_options',
        'etm-reports',
        array(__CLASS__, 'reports_page')
    );

    add_submenu_page(
        'etm-dashboard',
        'Settings',
        'Settings',
        'manage_options',
        'etm-settings',
        array(__CLASS__, 'settings_page')
    );

    add_submenu_page(
        'etm-dashboard',
        'Add New Task',
        'Add Task',
        'manage_options',
        'etm-add-task',
        array(__CLASS__, 'add_task_page')
    );
}

    public static function dashboard_page()
    {
        require ETM_PATH . 'admin/dashboard.php';
    }

    public static function tasks_page()
    {
        require ETM_PATH . 'admin/tasks.php';
    }

    public static function employees_page()
    {
        require ETM_PATH . 'admin/employees.php';
    }

    public static function reports_page()
    {
        require ETM_PATH . 'admin/reports.php';
    }

    public static function settings_page()
    {
        require ETM_PATH . 'admin/settings.php';
    }

    public static function add_task_page() {

    if (
        !current_user_can('manage_options') &&
        !current_user_can('etm_create_tasks')
    ) {
        wp_die('You do not have permission to add tasks.');
    }

    require_once ETM_PATH . 'admin/add-task.php';
}

    public function enqueue_admin_assets($hook) {

    if (
        !isset($_GET['page']) ||
        $_GET['page'] !== 'etm-reports'
    ) {
        return;
    }

    wp_enqueue_style(
        'etm-admin-style',
        ETM_URL . 'css/admin.css',
        array(),
        ETM_VERSION
    );
}
}
