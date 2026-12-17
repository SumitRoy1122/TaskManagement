
<?php
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Check permission
if (!current_user_can('etm_manage_employees')) {
    wp_die('You do not have permission to access this page.');
}

$tasks_table = $wpdb->prefix . 'etm_tasks';

// Allowed employee roles
$employee_roles = array(
    'etm_employee' => 'Employee',
    'etm_manager'  => 'Manager',
);

// Handle employee deletion
if (
    isset($_GET['action'], $_GET['employee_id']) &&
    $_GET['action'] === 'delete'
) {
    $employee_id = absint($_GET['employee_id']);

    check_admin_referer('etm_delete_employee_' . $employee_id);

    $user = get_user_by('id', $employee_id);

    if (
        $user &&
        array_intersect(
            array_keys($user->caps),
            array_keys($employee_roles)
        )
    ) {
        require_once ABSPATH . 'wp-admin/includes/user.php';

        // Reassign or delete related tasks before deleting an employee.
        $wpdb->delete(
            $tasks_table,
            array('assigned_to' => $employee_id),
            array('%d')
        );

        $wpdb->delete(
            $wpdb->prefix . 'etm_time_logs',
            array('user_id' => $employee_id),
            array('%d')
        );

        $wpdb->delete(
            $wpdb->prefix . 'etm_activity',
            array('user_id' => $employee_id),
            array('%d')
        );

        $wpdb->delete(
            $wpdb->prefix . 'etm_comments',
            array('user_id' => $employee_id),
            array('%d')
        );

        wp_delete_user($employee_id);

        echo '<div class="notice notice-success is-dismissible"><p>Employee deleted successfully.</p></div>';
    } else {
        echo '<div class="notice notice-error"><p>Invalid employee or manager account.</p></div>';
    }
}

// Search
$search = isset($_GET['s'])
    ? sanitize_text_field(wp_unslash($_GET['s']))
    : '';

// Role filter
$role_filter = isset($_GET['role'])
    ? sanitize_text_field(wp_unslash($_GET['role']))
    : '';

if ($role_filter !== '' && !array_key_exists($role_filter, $employee_roles)) {
    $role_filter = '';
}

// Pagination
$per_page = 10;

$current_page = isset($_GET['paged'])
    ? max(1, absint($_GET['paged']))
    : 1;

$offset = ($current_page - 1) * $per_page;

// Prepare employee query
$args = array(
    'number'  => $per_page,
    'offset'  => $offset,
    'orderby' => 'registered',
    'order'   => 'DESC',
    'role__in' => $role_filter
        ? array($role_filter)
        : array_keys($employee_roles),
);

if ($search !== '') {
    $args['search'] = '*' . $search . '*';
    $args['search_columns'] = array(
        'user_login',
        'user_email',
        'display_name',
        'user_nicename'
    );
}

// Fetch employees
$employee_query = new WP_User_Query($args);

$employees = $employee_query->get_results();

$total_employees = (int) $employee_query->get_total();

$total_pages = (int) ceil($total_employees / $per_page);

?>

<div class="wrap etm-employees">

    <h1 class="wp-heading-inline">Manage Employees</h1>

    <a href="<?php echo esc_url(admin_url('user-new.php')); ?>"
       class="page-title-action">
        Add New Employee
    </a>

    <hr class="wp-header-end">

    <!-- Employee Statistics -->

    <?php
    $all_employees = count_users();

    $employee_count = isset($all_employees['avail_roles']['etm_employee'])
        ? (int) $all_employees['avail_roles']['etm_employee']
        : 0;

    $manager_count = isset($all_employees['avail_roles']['etm_manager'])
        ? (int) $all_employees['avail_roles']['etm_manager']
        : 0;
    ?>

    <div class="etm-employee-stats">

        <div class="etm-stat-box">
            <h3>Total Employees</h3>
            <strong><?php echo esc_html($employee_count); ?></strong>
        </div>

        <div class="etm-stat-box">
            <h3>Total Managers</h3>
            <strong><?php echo esc_html($manager_count); ?></strong>
        </div>

        <div class="etm-stat-box">
            <h3>All Accounts</h3>
            <strong><?php echo esc_html($total_employees); ?></strong>
        </div>

    </div>

    <!-- Search and Filter -->

    <form method="get">

        <input type="hidden" name="page" value="etm-employees">

        <div class="etm-employee-filters">

            <input
                type="search"
                name="s"
                placeholder="Search employee..."
                value="<?php echo esc_attr($search); ?>"
            >

            <select name="role">

                <option value="">All Employees</option>

                <?php foreach ($employee_roles as $role_key => $role_name) : ?>

                    <option
                        value="<?php echo esc_attr($role_key); ?>"
                        <?php selected($role_filter, $role_key); ?>
                    >
                        <?php echo esc_html($role_name); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="button button-primary">
                Search
            </button>

            <a href="<?php echo esc_url(admin_url('admin.php?page=etm-employees')); ?>"
               class="button">
                Reset
            </a>

        </div>

    </form>

    <!-- Employee Table -->

    <table class="wp-list-table widefat fixed striped">

        <thead>

            <tr>
                <th width="5%">ID</th>
                <th width="20%">Employee</th>
                <th width="20%">Email</th>
                <th width="12%">Role</th>
                <th width="10%">Assigned Tasks</th>
                <th width="10%">Completed</th>
                <th width="10%">Registered</th>
                <th width="13%">Actions</th>
            </tr>

        </thead>

        <tbody>

        <?php if (!empty($employees)) : ?>

            <?php foreach ($employees as $employee) : ?>

                <?php

                $user_id = $employee->ID;

                // Task statistics
                $task_stats = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT
                            COUNT(*) AS total,
                            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress
                         FROM $tasks_table
                         WHERE assigned_to = %d",
                        $user_id
                    )
                );

                $roles = array_intersect(
                    array_keys($employee_roles),
                    (array) $employee->roles
                );

                $role_name = !empty($roles)
                    ? $employee_roles[reset($roles)]
                    : 'Unknown';

                ?>

                <tr>

                    <td>
                        <?php echo esc_html($user_id); ?>
                    </td>

                    <td>

                        <div class="etm-employee-profile">

                            <?php echo get_avatar($user_id, 40); ?>

                            <div>
                                <strong>
                                    <?php echo esc_html($employee->display_name); ?>
                                </strong>

                                <small>
                                    @<?php echo esc_html($employee->user_login); ?>
                                </small>
                            </div>

                        </div>

                    </td>

                    <td>
                        <a href="mailto:<?php echo esc_attr($employee->user_email); ?>">
                            <?php echo esc_html($employee->user_email); ?>
                        </a>
                    </td>

                    <td>
                        <span class="etm-role-badge">
                            <?php echo esc_html($role_name); ?>
                        </span>
                    </td>

                    <td>
                        <strong>
                            <?php echo esc_html((int) $task_stats->total); ?>
                        </strong>
                    </td>

                    <td>
                        <span class="etm-completed">
                            <?php echo esc_html((int) $task_stats->completed); ?>
                        </span>
                    </td>

                    <td>
                        <?php
                        echo esc_html(
                            date_i18n(
                                get_option('date_format'),
                                strtotime($employee->user_registered)
                            )
                        );
                        ?>
                    </td>

                    <td>

                        <a
                            href="<?php echo esc_url(
                                admin_url('user-edit.php?user_id=' . $user_id)
                            ); ?>"
                            class="button button-small"
                        >
                            Edit
                        </a>

                        <a
                            href="<?php echo esc_url(
                                add_query_arg(
                                    array(
                                        'page' => 'etm-employees',
                                        'action' => 'delete',
                                        'employee_id' => $user_id,
                                    ),
                                    admin_url('admin.php')
                                )
                            ); ?>"
                            class="button button-small etm-delete-btn"
                            onclick="return confirm('Are you sure you want to delete this employee? Their assigned tasks and related records will also be deleted.');"
                        >
                            Delete
                        </a>

                    </td>

                </tr>

                <?php if ((int) $task_stats->total > 0) : ?>

                    <tr class="etm-task-detail-row">
                        <td colspan="8">
                            <small>
                                Task breakdown:

                                Pending: <?php echo esc_html((int) $task_stats->pending); ?> |

                                In Progress: <?php echo esc_html((int) $task_stats->in_progress); ?> |

                                Completed: <?php echo esc_html((int) $task_stats->completed); ?>
                            </small>
                        </td>
                    </tr>

                <?php endif; ?>

            <?php endforeach; ?>

        <?php else : ?>

            <tr>
                <td colspan="8">
                    No employees found.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

    <!-- Pagination -->

    <?php if ($total_pages > 1) : ?>

        <div class="tablenav bottom">

            <div class="tablenav-pages">

                <?php

                echo wp_kses_post(
                    paginate_links(array(
                        'base' => add_query_arg(
                            'paged',
                            '%#%',
                            admin_url('admin.php?page=etm-employees')
                        ),
                        'format' => '',
                        'current' => $current_page,
                        'total' => $total_pages,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                        'add_args' => array_filter(array(
                            's' => $search,
                            'role' => $role_filter,
                        )),
                    ))
                );

                ?>

            </div>

        </div>

    <?php endif; ?>

</div>

<style>

.etm-employees {
    margin-top: 20px;
}

.etm-employee-stats {
    display: flex;
    gap: 20px;
    margin: 25px 0;
    flex-wrap: wrap;
}

.etm-stat-box {
    background: #fff;
    border: 1px solid #ddd;
    padding: 20px 25px;
    border-radius: 8px;
    min-width: 180px;
}

.etm-stat-box h3 {
    margin: 0 0 12px;
    color: #646970;
}

.etm-stat-box strong {
    font-size: 28px;
}

.etm-employee-filters {
    display: flex;
    gap: 10px;
    margin: 20px 0;
    flex-wrap: wrap;
}

.etm-employee-filters input,
.etm-employee-filters select {
    min-width: 180px;
}

.etm-employee-profile {
    display: flex;
    align-items: center;
    gap: 10px;
}

.etm-employee-profile img {
    border-radius: 50%;
}

.etm-employee-profile small {
    display: block;
    color: #777;
    margin-top: 4px;
}

.etm-role-badge {
    background: #e5f0ff;
    color: #135e96;
    padding: 5px 10px;
    border-radius: 4px;
}

.etm-completed {
    color: #008a20;
    font-weight: bold;
}

.etm-task-detail-row td {
    background: #f8f9fa;
    color: #555;
}

.etm-delete-btn {
    color: #b32d2e !important;
}

@media(max-width: 782px) {
    .etm-employee-stats {
        flex-direction: column;
    }

    .etm-employee-filters {
        flex-direction: column;
    }
}

</style>
