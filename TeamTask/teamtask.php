<?php 
/**
 * Plugin Name: Team Task Management
 * Plugin URI: https://profiles.wordpress.org/sumit315/profile/edit/group/1/
 * Description: Employee task management system for WordPress with task assignment, status tracking, deadlines, priority, time tracking, reports, and email notifications.
 * Version: 1.0.0
 * Author: Sumit Roy
 * Author URI: https://www.facebook.com/share/18ejeqU5rZ/?mibextid=wwXIfr
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: teamtask
 * Domain Path: /languages
 */


if (!defined('ABSPATH')) {
    exit;
}

define('ETM_VERSION', '1.0.0');
define('ETM_PATH', plugin_dir_path(__FILE__));
define('ETM_URL', plugin_dir_url(__FILE__));

require_once ETM_PATH . 'includes/class-activator.php';
require_once ETM_PATH . 'includes/class-database.php';
require_once ETM_PATH . 'includes/class-roles.php';
require_once ETM_PATH . 'includes/class-tasks.php';
require_once ETM_PATH . 'includes/class-time-tracker.php';
require_once ETM_PATH . 'includes/class-reports.php';
require_once ETM_PATH . 'includes/class-notifications.php';
require_once ETM_PATH . 'admin/class-admin-menu.php';
require_once ETM_PATH . 'public/class-shortcodes.php';
register_activation_hook(
    __FILE__,
    ['ETM_Database', 'activate']
);

register_deactivation_hook(
    __FILE__,
    ['ETM_Database', 'deactivate']
);

register_activation_hook(
    __FILE__,
    array('ETM_Activator', 'activate')
);

add_action('plugins_loaded', function () {

    ETM_Roles::init();
    ETM_Tasks::init();
    ETM_Time_Tracker::init();
    ETM_Reports::init();
    ETM_Notifications::init();
    ETM_Admin_Menu::init();
    ETM_Shortcodes::init();

});

add_action('admin_enqueue_scripts', 'etm_reports_enqueue_styles');

function etm_reports_enqueue_styles($hook) {

    if (!isset($_GET['page'])) {
        return;
    }

    if ($_GET['page'] !== 'etm-reports') {
        return;
    }

    wp_enqueue_style(
        'etm-reports-style',
        plugin_dir_url(__FILE__) . '/css/admin.css',
        array(),
        time()
    );
}

/**
 * Give WordPress Administrator full ETM permissions.
 */
function etm_add_default_admin_permissions() {
	//print_r(get_role('administrator'));
    $admin = get_role('administrator');

    if (!$admin) {
        return;
    }

    $capabilities = array(
        'etm_manage_tasks',
        'etm_create_tasks',
        'etm_assign_tasks',
        'etm_edit_tasks',
        'etm_delete_tasks',
        'etm_view_team_tasks',
        'etm_view_own_tasks',
        'etm_update_tasks',
        'etm_manage_employees',
        'etm_view_reports',
        'etm_view_own_reports',
        'etm_track_time',
        'etm_manage_settings',
        'etm_add_task'
    );

    foreach ($capabilities as $capability) {
        $admin->add_cap($capability);
    }
}

add_action('init', 'etm_add_default_admin_permissions');

