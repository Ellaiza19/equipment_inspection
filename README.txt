EQUIPMENT INSPECTION AND COMPLIANCE MONITORING  (IT30 midterm, NBSC)
PHP 8 + PDO + MySQL + Bootstrap 5 (no framework)

SETUP (XAMPP)
1. Copy this folder to  C:\xampp\htdocs\equipment_inspection
2. Start Apache + MySQL.
3. In phpMyAdmin, create and select a database named "equipment_inspection".
4. Import database.sql, then database_objects.sql (view, functions, procedures, triggers).
5. Open http://localhost/equipment_inspection/
   (For non-default MySQL credentials, set DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASS.)

RAILWAY DEPLOYMENT
1. Push this repository to GitHub and create a Railway project from that repository.
   Railway builds the included Dockerfile; deploy the PHP app as a service.
2. Add a MySQL service to the project. In the PHP service's Variables, add these
   references (replace "MySQL" if your database service has a different name):
     DB_HOST=${{MySQL.MYSQLHOST}}
     DB_PORT=${{MySQL.MYSQLPORT}}
     DB_NAME=${{MySQL.MYSQLDATABASE}}
     DB_USER=${{MySQL.MYSQLUSER}}
     DB_PASS=${{MySQL.MYSQLPASSWORD}}
3. Initialize the database once, before using the app. Connect to the Railway MySQL
   service using its public TCP proxy host/port and credentials, and select its
   MYSQLDATABASE. From Windows Command Prompt in this repository, run these two
   commands in order (replace the placeholders with the Railway values):
     mysql --host=PUBLIC_HOST --port=PUBLIC_PORT --user=MYSQLUSER --password --database=MYSQLDATABASE < database.sql
     mysql --host=PUBLIC_HOST --port=PUBLIC_PORT --user=MYSQLUSER --password --database=MYSQLDATABASE < database_objects.sql
   The mysql command-line client must be installed locally; --password prompts
   securely. Enable public networking for the MySQL service if needed for this
   one-time import. Do not run these scripts again on a database with live data:
   database.sql creates tables and includes demo records.
4. Generate a public domain for the PHP service in Railway's Settings > Networking.
   Open that domain to verify the login page, then log in.

SECURITY BEFORE PUBLIC USE
The SQL seed data contains the documented demo credentials below. Do not leave
these accounts active on a public deployment. Before deploying with real users,
remove or replace the demo users in database.sql; alternatively, after importing,
delete the demo users, register your first account, then run this SQL against the
Railway database to make it an admin (replace YOUR_USERNAME):
  UPDATE users SET role = 'Admin' WHERE username = 'YOUR_USERNAME';
Keep DB_PASS private and use Railway variable references rather than committing
credentials.

DEMO LOGINS
  Admin     admin / Admin@12345
  Inspector maya  / Inspector@123     (or register a new inspector)

ROLES
  Admin     - dashboard, reports, all inspections (read), all corrective actions (update status), equipment CRUD, checklist CRUD
  Inspector - dashboard, create inspections, record results, raise corrective actions, update own actions
  Self-registration always creates an Inspector. Admin accounts exist only in the database.

DATABASE (matches the ERD): equipment, inspector, inspection, checklist_item, inspection_details, corrective_action
  + users (login/RBAC support table, outside the business ERD)

FUNCTIONS  (return a value, used inside SELECT)           WHERE THE APP USES THEM
  fn_count_failed_items(inspection_no)                     inspection page, dashboards, inspection lists
  fn_count_open_actions(inspector_id | NULL)               both dashboards, Reports page
  fn_compliance_rate(equipment_id)                         Reports (inside sp_equipment_compliance_report)
  fn_days_overdue(due, status) / fn_is_overdue(due,status) corrective-action view and tables

PROCEDURES (saved SQL, run on demand with CALL)           WHERE THE APP USES THEM
  sp_create_inspection      (transaction, COMMIT/ROLLBACK) My Inspections > Create
  sp_save_inspection_result (validates Pass/Fail/N-A, note) Inspection page > Save results
  sp_add_corrective_action  (transaction, generates CA-xx)  Inspection page > Create corrective action
  sp_update_action_status   (transaction, BR5)              Corrective Actions > Save
  sp_register_inspector     (transaction)                   Register page
  sp_overdue_actions / sp_equipment_compliance_report       Admin > Reports

TRIGGERS: trg_corrective_action_insert (BR4), trg_corrective_action_completion (BR5), trg_detail_result_guard
VIEW: vw_corrective_action_detail
Try them in phpMyAdmin with demo_procedures_functions.sql

SECURITY: bcrypt password_hash, prepared statements, CSRF tokens, session_regenerate_id on login,
  HttpOnly + SameSite cookies, login lockout (5 tries), server-side role checks on every page,
  inspectors can only open their own inspections/actions, output escaping (htmlspecialchars).

DEFENSE DEMO SCRIPT
  1 Register an inspector -> login -> inspector dashboard
  2 Try /admin/dashboard.php as inspector -> 403
  3 Create inspection (calls sp_create_inspection) -> mark an item Fail with a note -> create corrective action
  4 Set action to Closed -> completion date auto-filled by trigger
  5 Logout -> login as admin -> see the action in Corrective Actions -> add equipment
