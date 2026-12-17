
=== Employee Task Manager ===
Contributors: sumit315
Tags: task management, project management, employee management, task tracker, time tracking
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage employee tasks, assignments, deadlines, priorities, task progress, reports, and working time directly from your WordPress website.

== Description ==

Employee Task Manager is a WordPress plugin designed to help businesses and teams organize employee tasks and monitor work progress from their WordPress website.

The plugin provides task management features for administrators, managers, and employees. Administrators and authorized managers can assign tasks, set priorities and deadlines, and monitor task progress. Employees can view their assigned tasks, update task statuses, add notes, and track working time.

The plugin provides both WordPress administration and frontend interfaces, allowing authorized users to manage their work without needing direct access to the WordPress administration dashboard.

= Main Features =

* **Role-based access:** Admin, Manager, and Employee roles.
* **Task assignment:** Assign tasks to individual employees.
* **Task management:** Create, view, edit, and manage tasks.
* **Task priorities:** Set task priorities such as Low, Medium, High, and Urgent.
* **Task statuses:** Track task progress using configurable workflow statuses.
* **Deadline management:** Set task start dates and deadlines.
* **Employee dashboard:** Provide employees with an overview of their assigned tasks.
* **Admin dashboard:** View task and employee activity.
* **Task notes and comments:** Allow users to add notes to tasks.
* **Time tracking:** Record time spent working on assigned tasks.
* **Employee reports:** Review employee task progress and work reports.
* **Email notifications:** Send task-related notifications using WordPress email functionality.
* **Frontend dashboard:** Allow authorized users to access task management features through WordPress pages.
* **WordPress admin integration:** Manage tasks and employees from the WordPress dashboard.

= Task Status Workflow =

The plugin can support the following task statuses:

* Pending
* Assigned
* Accepted
* In Progress
* On Hold
* Under Review
* Revision Required
* Testing
* Completed
* Cancelled

Available statuses and permitted status changes depend on the plugin configuration and user permissions.

= User Roles =

**Administrator**

* Manage plugin settings.
* Create and assign tasks.
* Manage employees and managers.
* View task and employee reports.
* Monitor task progress and time records.

**Manager**

* Create and assign tasks when authorized.
* Manage assigned team tasks.
* Monitor employee progress.
* Review task statuses and reports.

**Employee**

* View assigned tasks.
* Update permitted task statuses.
* Add task notes and comments.
* Record time spent on tasks.
* View personal task information and reports.

== Installation ==

= Automatic Installation =

1. Log in to your WordPress administration dashboard.
2. Navigate to Plugins > Add New Plugin.
3. Search for Employee Task Manager.
4. Click Install Now.
5. Click Activate after installation.

= Manual Installation =

1. Download the Employee Task Manager plugin ZIP file.
2. Extract the ZIP file.
3. Upload the `employee-task-manager` folder to `/wp-content/plugins/`.
4. Log in to your WordPress administration dashboard.
5. Navigate to Plugins > Installed Plugins.
6. Find Employee Task Manager.
7. Click Activate.

= Initial Setup =

1. Activate the plugin.
2. Open the Task Manager menu in your WordPress dashboard.
3. Review the plugin settings.
4. Create or assign the appropriate user roles.
5. Add employees to your WordPress website.
6. Create tasks and assign them to employees.
7. Create a WordPress page for the frontend dashboard if frontend shortcodes are enabled.
8. Add the appropriate plugin shortcode to the page.

= Available Shortcodes =

The following shortcodes are provided when their corresponding frontend modules are enabled:

* `[dashboard]` - Display the task management dashboard.
* `[my_tasks]` - Display tasks assigned to the logged-in employee.
* `[task_details]` - Display task details.
* `[my_reports]` - Display personal employee reports.

Add a shortcode to a WordPress page using the WordPress Shortcode block or the page editor.

Access to frontend features depends on the user's login status and plugin permissions.

== Frequently Asked Questions ==

= What is Employee Task Manager? =

Employee Task Manager is a WordPress plugin that helps businesses assign tasks to employees, track task progress, manage deadlines, and monitor employee work.

= Which user roles are supported? =

The plugin is designed for three primary roles: Administrator, Manager, and Employee.

= Can an administrator create tasks? =

Yes. WordPress administrators should have permission to manage tasks and assign them to employees.

= Can managers assign tasks? =

Managers can create and assign tasks when the required plugin permissions are enabled.

= Can employees update task statuses? =

Yes. Employees can update the status of their assigned tasks according to the permissions and workflow configured by the plugin.

= Can employees add notes to tasks? =

Yes. The task management interface can provide a notes and comments feature for task-related communication.

= Does the plugin support deadlines and priorities? =

Yes. Tasks can have start dates, deadlines, and priority levels.

= Does the plugin support time tracking? =

Yes. The time tracking feature records time entries associated with tasks and employees.

= Can administrators view employee reports? =

Yes. Authorized administrators can review employee task progress and available reports.

= Does the plugin send email notifications? =

The plugin uses WordPress email functionality to send task-related notifications when the notification feature is enabled.

= Can employees access tasks without entering the WordPress admin dashboard? =

Yes. The plugin is designed to provide frontend task management interfaces through WordPress shortcodes.

= What happens if I deactivate the plugin? =

Deactivation disables the plugin's functionality. Database tables and stored records may remain in the database. Back up your website before deactivating or uninstalling the plugin.

= Does the plugin require an external account or service? =

The plugin is designed to work within your WordPress installation. Email notifications use the WordPress email system. No external account is required for the core task management functionality.

== Privacy ==

Employee Task Manager may store information related to tasks and employee activity in your WordPress database.

Depending on the features used, stored information may include:

* Task titles and descriptions.
* Employee and task assignment information.
* Task status, priority, and deadlines.
* Task notes and comments.
* Time tracking records.
* Task activity and report information.

Website administrators are responsible for informing their users about the collection and handling of this information through their website privacy policy.

The plugin uses WordPress user authentication and permission checks to control access to task information.

== Screenshots ==

1. Employee Task Manager administration dashboard.
2. Task management and task listing screen.
3. Add and edit task form.
4. Employee management screen.
5. Employee frontend dashboard.
6. My Tasks screen with task status controls.
7. Task details and comments screen.
8. Employee reports screen.
9. Time tracking interface.
10. Plugin settings screen.

== Changelog ==

= 1.0.0 =
* Initial release.
* Added role-based task management structure.
* Added task assignment and task priority management.
* Added task status management.
* Added deadline management.
* Added employee dashboard functionality.
* Added frontend task management interfaces.
* Added task notes and comments functionality.
* Added time tracking functionality.
* Added employee reporting functionality.
* Added email notification functionality.
* Added WordPress administration integration.

== Upgrade Notice ==

= 1.0.0 =
Initial release of Employee Task Manager.
