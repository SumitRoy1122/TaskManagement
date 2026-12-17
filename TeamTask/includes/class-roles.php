
<?php

if (!defined('ABSPATH')) {
    exit;
}

class ETM_Roles
{
    public static function init()
    {
        // Register future role-related hooks here.
    }

    public static function create_roles()
    {
        $admin = get_role('administrator');

        $admin_caps = [
            'etm_manage_tasks',
            'etm_create_tasks',
            'etm_assign_tasks',
            'etm_view_team_tasks',
            'etm_view_own_tasks',
            'etm_update_tasks',
            'etm_track_time',
            'etm_view_reports',
            'etm_view_own_reports',
            'etm_manage_settings',
            'etm_add_task'
        ];

        foreach ($admin_caps as $cap) {
            if ($admin) {
                $admin->add_cap($cap);
            }
        }

        add_role('etm_manager', 'Manager', [
            'read' => true,
            'etm_create_tasks' => true,
            'etm_assign_tasks' => true,
            'etm_view_team_tasks' => true,
            'etm_view_own_tasks' => true,
            'etm_update_tasks' => true,
            'etm_track_time' => true,
            'etm_view_reports' => true,
            'etm_view_own_reports' => true
        ]);

        add_role('etm_employee', 'Employee', [
            'read' => true,
            'etm_view_own_tasks' => true,
            'etm_update_tasks' => true,
            'etm_track_time' => true,
            'etm_view_own_reports' => true
        ]);
    }
}
