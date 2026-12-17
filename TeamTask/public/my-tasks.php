
<?php

if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    echo '<p>Please log in to view your tasks.</p>';
    return;
}

global $wpdb;

$tasks_table    = $wpdb->prefix . 'etm_tasks';
$comments_table = $wpdb->prefix . 'etm_comments';

$current_user = get_current_user_id();

$message = '';
$error = '';

// Handle status and note submission
if (
    isset($_POST['etm_update_task']) &&
    isset($_POST['etm_task_nonce'])
) {

    $task_id = absint($_POST['task_id'] ?? 0);

    if (
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['etm_task_nonce'])),
            'etm_update_task_' . $task_id
        )
    ) {
        wp_die('Security verification failed.');
    }

    // Verify task belongs to logged-in employee
    $task = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $tasks_table
             WHERE id = %d AND assigned_to = %d",
            $task_id,
            $current_user
        )
    );

    if (!$task) {
        wp_die('You are not allowed to update this task.');
    }

    $status = sanitize_text_field(
        wp_unslash($_POST['task_status'] ?? '')
    );

    $note = sanitize_textarea_field(
        wp_unslash($_POST['task_note'] ?? '')
    );

    

    $allowed_statuses = array(
    'pending',
    'assigned',
    'accepted',
    'in_progress',
    'on_hold',
    'under_review',
    'revision_required',
    'testing',
    'completed',
    'cancelled'
);

    if (!in_array($status, $allowed_statuses, true)) {

        $error = 'Invalid task status.';

    } else {

        // Update task status
        $updated = $wpdb->update(
            $tasks_table,
            array(
                'status' => $status
            ),
            array(
                'id' => $task_id,
                'assigned_to' => $current_user
            ),
            array('%s'),
            array('%d', '%d')
        );

        if ($updated === false) {

            $error = 'Unable to update task status.';

        } else {

            // Save progress note
            if (!empty($note)) {

                $comment_saved = $wpdb->insert(
                    $comments_table,
                    array(
                        'task_id' => $task_id,
                        'user_id' => $current_user,
                        'comment' => $note,
                        'created_at' => current_time('mysql')
                    ),
                    array('%d', '%d', '%s', '%s')
                );

                if (!$comment_saved) {
                    $error = 'Status updated, but note could not be saved.';
                }
            }

            if (!$error) {
                $message = 'Task updated successfully!';
            }
        }
    }
}

// Get employee tasks
$tasks = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM $tasks_table
         WHERE assigned_to = %d
         ORDER BY id DESC",
        $current_user
    )
);

?>

<div class="wrap etm-my-tasks">

    <h2>My Tasks</h2>

    <?php if ($message) : ?>
        <div class="etm-success">
            <?php echo esc_html($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error) : ?>
        <div class="etm-error">
            <?php echo esc_html($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($tasks) : ?>

        <?php foreach ($tasks as $task) : ?>

            <div class="etm-task-card">

                <h3>
                    <?php echo esc_html($task->title); ?>
                </h3>

                <p>
                    <?php echo esc_html($task->description); ?>
                </p>

                <p>
                    <strong>Priority:</strong>
                    <?php echo esc_html(ucfirst($task->priority)); ?>
                </p>

                <p>
                    <strong>Deadline:</strong>
                    <?php echo esc_html($task->due_date ?: 'Not set'); ?>
                </p>

                <p>
                    <strong>Current Status:</strong>
                    <?php echo esc_html(ucwords(str_replace('_', ' ', $task->status))); ?>
                </p>

                <hr>

                <h4>Update Task Status & Add Note</h4>

                <form method="post">

                    <?php
                    wp_nonce_field(
                        'etm_update_task_' . $task->id,
                        'etm_task_nonce'
                    );
                    ?>

                    <input
                        type="hidden"
                        name="task_id"
                        value="<?php echo esc_attr($task->id); ?>"
                    >

                    <p>
                        <label><strong>Update Status</strong></label>

                        

                        <select name="task_status" required>
                            <option value="pending" <?php selected($task->status, 'pending'); ?>>Pending</option>
                            <option value="assigned" <?php selected($task->status, 'assigned'); ?>>Assigned</option>
                            <option value="accepted" <?php selected($task->status, 'accepted'); ?>>Accepted</option>
                            <option value="in_progress" <?php selected($task->status, 'in_progress'); ?>>In Progress</option>
                            <option value="on_hold" <?php selected($task->status, 'on_hold'); ?>>On Hold</option>
                            <option value="under_review" <?php selected($task->status, 'under_review'); ?>>Under Review</option>
                            <option value="revision_required" <?php selected($task->status, 'revision_required'); ?>>Revision Required</option>
                            <option value="testing" <?php selected($task->status, 'testing'); ?>>Testing</option>
                            <option value="completed" <?php selected($task->status, 'completed'); ?>>Completed</option>
                            <option value="cancelled" <?php selected($task->status, 'cancelled'); ?>>Cancelled</option>
                        </select>

                        

                    </p>

                    <p>
                        <label><strong>Progress Note</strong></label>

                        <textarea
                            name="task_note"
                            rows="4"
                            placeholder="Write your work progress or update..."
                        ></textarea>
                    </p>

                    <button
                        type="submit"
                        name="etm_update_task"
                        class="etm-update-btn"
                    >
                        Update Task
                    </button>

                </form>

                <hr>

                <h4>Task Notes History</h4>

                <?php

                $comments = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM $comments_table
                         WHERE task_id = %d
                         ORDER BY created_at DESC",
                        $task->id
                    )
                );

                ?>

                <?php if ($comments) : ?>

                    <?php foreach ($comments as $comment) : ?>

                        <div class="etm-task-note">

                            <p>
                                <?php echo esc_html($comment->comment); ?>
                            </p>

                            <small>
                                <?php
                                echo esc_html(
                                    get_the_author_meta(
                                        'display_name',
                                        $comment->user_id
                                    )
                                );
                                ?>
                                -
                                <?php echo esc_html($comment->created_at); ?>
                            </small>

                        </div>

                    <?php endforeach; ?>

                <?php else : ?>

                    <p>No notes added yet.</p>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else : ?>

        <p>No tasks assigned to you yet.</p>

    <?php endif; ?>

</div>
<style>
    .etm-my-tasks {
    max-width: 1100px;
    margin: 20px auto;
}

.etm-task-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 22px;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,.05);
}

.etm-task-card h3 {
    color: #1e40af;
    font-size: 21px;
}

.etm-task-card textarea,
.etm-task-card select {
    width: 100%;
    max-width: 100%;
    padding: 10px;
    margin-top: 8px;
}

.etm-update-btn {
    background: #2563eb;
    color: white;
    padding: 11px 22px;
    border: 0;
    border-radius: 5px;
    cursor: pointer;
}

.etm-success {
    background: #dcfce7;
    padding: 12px;
    margin-bottom: 15px;
    color: #166534;
}

.etm-error {
    background: #fee2e2;
    padding: 12px;
    margin-bottom: 15px;
    color: #991b1b;
}

.etm-task-note {
    background: #f8fafc;
    border-left: 3px solid #2563eb;
    padding: 10px 15px;
    margin: 10px 0;
}
</style>