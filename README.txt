EQUIPMENT INSPECTION AND COMPLIANCE MONITORING  (IT30 midterm, NBSC)
PHP 8 + PDO + MySQL + Bootstrap 5 (no framework)

SETUP (XAMPP)
1. Copy this folder to  C:\xampp\htdocs\equipment_inspection
2. Start Apache + MySQL.
3. phpMyAdmin > Import  database.sql           (creates DB "equipment_inspection" + sample data)
4. phpMyAdmin > Import  database_objects.sql   (view, function, procedure, triggers) - run AFTER step 3
5. Open http://localhost/equipment_inspection/
   (If your MySQL root has a password, edit includes/db.php)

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
