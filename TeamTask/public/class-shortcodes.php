
<?php

if (!defined('ABSPATH')) {
    exit;
}

class ETM_Shortcodes
{
    public static function init()
    {
        add_shortcode(
            'etm_dashboard',
            [__CLASS__, 'dashboard']
        );

        add_shortcode(
            'etm_my_tasks',
            [__CLASS__, 'my_tasks']
        );
    }

    public static function dashboard()
    {
        if (!is_user_logged_in()) {
            return '<p>Please log in to access your dashboard.</p>';
        }

        if (!current_user_can('etm_view_own_tasks')) {
            return '<p>You do not have permission.</p>';
        }

        ob_start();

        require ETM_PATH . 'public/dashboard.php';

        return ob_get_clean();
    }

    public static function my_tasks()
    {
        if (!is_user_logged_in()) {
            return '<p>Please log in first.</p>';
        }

        ob_start();

        require ETM_PATH . 'public/my-tasks.php';

        return ob_get_clean();
    }

    public function my_reports() {

    ob_start();

    include ETM_PATH . 'public/my-reports.php';

    return ob_get_clean();
}
}
