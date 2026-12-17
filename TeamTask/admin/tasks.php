
<?php
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$tasks_table = $wpdb->prefix . 'etm_tasks';

// Check permission
if (!current_user_can('etm_manage_tasks')) {
    wp_die('You do not have permission to access this page.');
}

// Delete task
if (
    isset($_GET['action'], $_GET['task_id']) &&
    $_GET['action'] === 'delete'
) {
    $task_id = absint($_GET['task_id']);

    check_admin_referer('etm_delete_task_' . $task_id);

    $deleted = $wpdb->delete(
        $tasks_table,
        array('id' => $task_id),
        array('%d')
    );

    if ($deleted !== false) {
        // Delete related records
        $wpdb->delete(
            $wpdb->prefix . 'etm_time_logs',
            array('task_id' => $task_id),
            array('%d')
        );

        $wpdb->delete(
            $wpdb->prefix . 'etm_activity',
            array('task_id' => $task_id),
            array('%d')
        );

        $wpdb->delete(
            $wpdb->prefix . 'etm_comments',
            array('task_id' => $task_id),
            array('%d')
        );

        echo '<div class="notice notice-success is-dismissible"><p>Task deleted successfully.</p></div>';
    }
}

// Search
$search = isset($_GET['s'])
    ? sanitize_text_field(wp_unslash($_GET['s']))
    : '';

// Filters
$status = isset($_GET['status'])
    ? sanitize_text_field(wp_unslash($_GET['status']))
    : '';

$priority = isset($_GET['priority'])
    ? sanitize_text_field(wp_unslash($_GET['priority']))
    : '';

// Pagination
$per_page = 10;

$current_page = isset($_GET['paged'])
    ? max(1, absint($_GET['paged']))
    : 1;

$offset = ($current_page - 1) * $per_page;

// Build query
$where = array('1=1');
$params = array();

if ($search !== '') {
    $like = '%' . $wpdb->esc_like($search) . '%';

    $where[] = '(t.title LIKE %s OR t.description LIKE %s)';
    $params[] = $like;
    $params[] = $like;
}

if ($status !== '') {
    $where[] = 't.status = %s';
    $params[] = $status;
}

if ($priority !== '') {
    $where[] = 't.priority = %s';
    $params[] = $priority;
}

$where_sql = implode(' AND ', $where);

$count_sql = "SELECT COUNT(*)
    FROM $tasks_table t
    WHERE $where_sql";

$total_tasks = (int) $wpdb->get_var(
    !empty($params)
        ? $wpdb->prepare($count_sql, $params)
        : $count_sql
);

$total_pages = ceil($total_tasks / $per_page);

// Get tasks with employee information
$sql = "SELECT t.*, 
        assigned.display_name AS employee_name,
        creator.display_name AS assigned_by_name
        FROM $tasks_table t
        LEFT JOIN {$wpdb->users} assigned
            ON t.assigned_to = assigned.ID
        LEFT JOIN {$wpdb->users} creator
            ON t.assigned_by = creator.ID
        WHERE $where_sql
        ORDER BY t.id DESC
        LIMIT %d OFFSET %d";

$query_params = $params;
$query_params[] = $per_page;
$query_params[] = $offset;

$tasks = $wpdb->get_results(
    $wpdb->prepare($sql, $query_params)
);

// Status badge
function etm_admin_task_status_badge($status)
{
    $colors = array(
        'pending' => '#f0ad4e',
        'in_progress' => '#2271b1',
        'completed' => '#46b450',
        'on_hold' => '#777777',
        'cancelled' => '#dc3232',
    );

    $color = isset($colors[$status])
        ? $colors[$status]
        : '#777777';

    return sprintf(
        '<span style="background:%s;color:#fff;padding:4px 9px;border-radius:4px;">%s</span>',
        esc_attr($color),
        esc_html(ucwords(str_replace('_', ' ', $status)))
    );
}

if (
    !current_user_can('etm_create_tasks') &&
    !current_user_can('manage_options')
) {
    wp_die('You do not have permission to add tasks.');
}


if (isset($_POST['etm_add_task'])) {

    if (
        !current_user_can('etm_create_tasks') &&
        !current_user_can('manage_options')
    ) {
        wp_die('Permission denied.');
    }

    check_admin_referer('etm_create_task');

    // Your existing task insertion code here
}




if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('manage_options')) {
    wp_die('Sorry, you are not allowed to access this page.');
}

?>

<div class="wrap etm-admin-tasks">

    <h1 class="wp-heading-inline">Manage Tasks</h1>

    <a href="<?php echo esc_url(admin_url('admin.php?page=etm-add-task')); ?>"
       class="page-title-action">
        Add New Task
    </a>

    <hr class="wp-header-end">

    <!-- Dashboard Summary -->

    <div class="etm-task-summary">

        <div class="etm-summary-box">
            <h3>Total Tasks</h3>
            <strong><?php echo esc_html($total_tasks); ?></strong>
        </div>

        <div class="etm-summary-box">
            <h3>Current Filter</h3>
            <strong>
                <?php echo esc_html($status ? ucwords(str_replace('_', ' ', $status)) : 'All'); ?>
            </strong>
        </div>

    </div>

    <!-- Search and Filters -->

    <form method="get" action="">

        <input type="hidden" name="page" value="etm-tasks">

        <div class="etm-filter-bar">

            <input
                type="search"
                name="s"
                placeholder="Search task..."
                value="<?php echo esc_attr($search); ?>"
            >

            <select name="status">
                <option value="">All Status</option>
                <option value="pending" <?php selected($status, 'pending'); ?>>Pending</option>
                <option value="in_progress" <?php selected($status, 'in_progress'); ?>>In Progress</option>
                <option value="completed" <?php selected($status, 'completed'); ?>>Completed</option>
                <option value="on_hold" <?php selected($status, 'on_hold'); ?>>On Hold</option>
                <option value="cancelled" <?php selected($status, 'cancelled'); ?>>Cancelled</option>
            </select>

            <select name="priority">
                <option value="">All Priorities</option>
                <option value="low" <?php selected($priority, 'low'); ?>>Low</option>
                <option value="medium" <?php selected($priority, 'medium'); ?>>Medium</option>
                <option value="high" <?php selected($priority, 'high'); ?>>High</option>
                <option value="urgent" <?php selected($priority, 'urgent'); ?>>Urgent</option>
            </select>

            <button type="submit" class="button button-primary">
                Apply Filter
            </button>

            <a href="<?php echo esc_url(admin_url('admin.php?page=etm-tasks')); ?>"
               class="button">
                Reset
            </a>

        </div>

    </form>

    <!-- Tasks Table -->

    <table class="wp-list-table widefat fixed striped">

        <thead>
            <tr>
                <th width="5%">ID</th>
                <th width="20%">Task</th>
                <th width="13%">Assigned To</th>
                <th width="12%">Assigned By</th>
                <th width="10%">Priority</th>
                <th width="10%">Status</th>
                <th width="12%">Deadline</th>
                <th width="18%">Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php if (!empty($tasks)) : ?>

            <?php foreach ($tasks as $task) : ?>

                <tr>

                    <td>
                        <?php echo esc_html($task->id); ?>
                    </td>

                    <td>
                        <strong>
                            <?php echo esc_html($task->title); ?>
                        </strong>

                        <p>
                            <?php
                            echo esc_html(
                                wp_trim_words(
                                    wp_strip_all_tags($task->description),
                                    12
                                )
                            );
                            ?>
                        </p>
                    </td>

                    <td>
                        <?php echo esc_html($task->employee_name ?: 'Unassigned'); ?>
                    </td>

                    <td>
                        <?php echo esc_html($task->assigned_by_name ?: '-'); ?>
                    </td>

                    <td>
                        <?php
                        $priority_colors = array(
                            'low' => '#46b450',
                            'medium' => '#2271b1',
                            'high' => '#f0ad4e',
                            'urgent' => '#dc3232',
                        );

                        $priority_color = $priority_colors[$task->priority] ?? '#777777';
                        ?>

                        <span style="color:<?php echo esc_attr($priority_color); ?>;font-weight:600;">
                            <?php echo esc_html(ucfirst($task->priority)); ?>
                        </span>
                    </td>

                    <td>
                        <?php echo wp_kses_post(etm_admin_task_status_badge($task->status)); ?>
                    </td>

                    <td>
                        <?php
                        echo $task->due_date
                            ? esc_html(date_i18n(
                                get_option('date_format'),
                                strtotime($task->due_date)
                            ))
                            : '-';
                        ?>
                    </td>

                    <td>

                        <a href="<?php echo esc_url(
                            admin_url('admin.php?page=etm-add-task&task_id=' . absint($task->id))
                        ); ?>" class="button button-small">
                            Edit
                        </a>

                        <a href="<?php echo esc_url(
                            wp_nonce_url(
                                admin_url(
                                    'admin.php?page=etm-tasks&action=delete&task_id=' . absint($task->id)
                                ),
                                'etm_delete_task_' . absint($task->id)
                            )
                        ); ?>"
                           class="button button-small"
                           onclick="return confirm('Are you sure you want to delete this task and its related records?');">
                            Delete
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

        <?php else : ?>

            <tr>
                <td colspan="8">
                    No tasks found.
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
                            admin_url('admin.php?page=etm-tasks')
                        ),
                        'format' => '',
                        'current' => $current_page,
                        'total' => $total_pages,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                        'add_args' => array_filter(array(
                            's' => $search,
                            'status' => $status,
                            'priority' => $priority,
                        )),
                    ))
                );
                ?>

            </div>

        </div>

    <?php endif; ?>

</div>

<style>
.etm-admin-tasks {
    margin-top: 20px;
}

.etm-task-summary {
    display: flex;
    gap: 20px;
    margin: 20px 0;
}

.etm-summary-box {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 18px 25px;
    min-width: 180px;
}

.etm-summary-box h3 {
    margin: 0 0 10px;
    color: #646970;
}

.etm-summary-box strong {
    font-size: 25px;
}

.etm-filter-bar {
    display: flex;
    gap: 10px;
    margin: 20px 0;
    flex-wrap: wrap;
}

.etm-filter-bar input,
.etm-filter-bar select {
    min-width: 150px;
}

.etm-admin-tasks table td {
    vertical-align: middle;
}

@media(max-width: 782px) {
    .etm-task-summary {
        flex-wrap: wrap;
    }

    .etm-filter-bar {
        flex-direction: column;
    }
}
</style>
