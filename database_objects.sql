-- =====================================================================
-- File 2 of 2: FUNCTIONS, VIEW, PROCEDURES, TRIGGERS
-- Run AFTER database.sql (phpMyAdmin: select equipment_inspection > Import)
--
--   FUNCTIONS  return a value and are used inside SELECT expressions.
--   PROCEDURES save a set of SQL commands and run on demand with CALL.
-- =====================================================================
USE equipment_inspection;

DROP VIEW IF EXISTS vw_corrective_action_detail;
DROP FUNCTION IF EXISTS fn_count_failed_items;
DROP FUNCTION IF EXISTS fn_count_open_actions;
DROP FUNCTION IF EXISTS fn_compliance_rate;
DROP FUNCTION IF EXISTS fn_days_overdue;
DROP FUNCTION IF EXISTS fn_is_overdue;
DROP PROCEDURE IF EXISTS sp_create_inspection;
DROP PROCEDURE IF EXISTS sp_save_inspection_result;
DROP PROCEDURE IF EXISTS sp_add_corrective_action;
DROP PROCEDURE IF EXISTS sp_update_action_status;
DROP PROCEDURE IF EXISTS sp_register_inspector;
DROP PROCEDURE IF EXISTS sp_overdue_actions;
DROP PROCEDURE IF EXISTS sp_equipment_compliance_report;
DROP TRIGGER IF EXISTS trg_corrective_action_completion;
DROP TRIGGER IF EXISTS trg_corrective_action_insert;
DROP TRIGGER IF EXISTS trg_detail_result_guard;

DELIMITER $$

-- ======================== FUNCTIONS (used in SELECT) ========================

-- F1: number of failed checklist items in one inspection
CREATE FUNCTION fn_count_failed_items(p_inspection_no VARCHAR(10))
RETURNS INT
READS SQL DATA
BEGIN
  DECLARE v_count INT;
  SELECT COUNT(*) INTO v_count FROM inspection_details
  WHERE inspection_no = p_inspection_no AND result = 'Fail';
  RETURN v_count;
END$$

-- F2: number of corrective actions not yet Closed (one inspector, or ALL when NULL)
CREATE FUNCTION fn_count_open_actions(p_inspector_id VARCHAR(10))
RETURNS INT
READS SQL DATA
BEGIN
  DECLARE v_count INT;
  SELECT COUNT(*) INTO v_count
  FROM corrective_action ca JOIN inspection i ON i.inspection_no = ca.inspection_no
  WHERE ca.status <> 'Closed' AND (p_inspector_id IS NULL OR i.inspector_id = p_inspector_id);
  RETURN v_count;
END$$

-- F3: compliance rate (%) of a machine = Pass / (Pass + Fail); NULL when nothing was evaluated
CREATE FUNCTION fn_compliance_rate(p_equipment_id VARCHAR(10))
RETURNS DECIMAL(5,2)
READS SQL DATA
BEGIN
  DECLARE v_pass INT; DECLARE v_fail INT;
  SELECT COALESCE(SUM(d.result = 'Pass'), 0), COALESCE(SUM(d.result = 'Fail'), 0) INTO v_pass, v_fail
  FROM inspection i JOIN inspection_details d ON d.inspection_no = i.inspection_no
  WHERE i.equipment_id = p_equipment_id;
  IF v_pass + v_fail = 0 THEN RETURN NULL; END IF;
  RETURN ROUND(v_pass * 100 / (v_pass + v_fail), 2);
END$$

-- F4: days a corrective action is past its due date (0 when closed or not yet due)
CREATE FUNCTION fn_days_overdue(p_due DATE, p_status VARCHAR(20))
RETURNS INT
NOT DETERMINISTIC
NO SQL
BEGIN
  IF p_status <> 'Closed' AND p_due < CURDATE() THEN RETURN DATEDIFF(CURDATE(), p_due); END IF;
  RETURN 0;
END$$

-- F5: 1/0 overdue flag built on F4
CREATE FUNCTION fn_is_overdue(p_due DATE, p_status VARCHAR(20))
RETURNS TINYINT
NOT DETERMINISTIC
NO SQL
BEGIN
  RETURN IF(fn_days_overdue(p_due, p_status) > 0, 1, 0);
END$$

DELIMITER ;

-- VIEW (uses the functions above)
CREATE VIEW vw_corrective_action_detail AS
SELECT ca.action_id, ca.inspection_no, i.inspection_date, i.inspector_id, n.inspector_name,
       e.equipment_id, e.equipment_name, e.installation_area,
       c.checklist_item_id, c.checklist_item_name, d.finding_note,
       ca.responsible_person, ca.due_date, ca.status, ca.completion_date,
       fn_is_overdue(ca.due_date, ca.status)   AS is_overdue,
       fn_days_overdue(ca.due_date, ca.status) AS days_overdue
FROM corrective_action ca
JOIN inspection_details d ON d.inspection_no = ca.inspection_no AND d.checklist_item_id = ca.checklist_item_id
JOIN inspection i ON i.inspection_no = ca.inspection_no
JOIN inspector n  ON n.inspector_id = i.inspector_id
JOIN equipment e  ON e.equipment_id = i.equipment_id
JOIN checklist_item c ON c.checklist_item_id = ca.checklist_item_id;

DELIMITER $$

-- ======================== PROCEDURES (run with CALL) ========================

-- P1 (transaction): create an inspection and pre-load every checklist item as 'Not Applicable'
CREATE PROCEDURE sp_create_inspection(
  IN p_inspection_no VARCHAR(10), IN p_date DATE,
  IN p_equipment_id VARCHAR(10),  IN p_inspector_id VARCHAR(10))
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN ROLLBACK; RESIGNAL; END;

  START TRANSACTION;
    INSERT INTO inspection (inspection_no, inspection_date, equipment_id, inspector_id)
    VALUES (p_inspection_no, p_date, p_equipment_id, p_inspector_id);

    INSERT INTO inspection_details (inspection_no, checklist_item_id, result, finding_note)
    SELECT p_inspection_no, checklist_item_id, 'Not Applicable', NULL FROM checklist_item;
  COMMIT;
END$$

-- P2: record one checklist result (BR3) - validates value and requires a note for Fail
CREATE PROCEDURE sp_save_inspection_result(
  IN p_inspection_no VARCHAR(10), IN p_item_id VARCHAR(10), IN p_result VARCHAR(20), IN p_note TEXT)
BEGIN
  IF p_result NOT IN ('Pass','Fail','Not Applicable') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Result must be Pass, Fail or Not Applicable.';
  END IF;
  IF p_result = 'Fail' AND (p_note IS NULL OR TRIM(p_note) = '') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A finding note is required for a failed item.';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM inspection_details WHERE inspection_no = p_inspection_no AND checklist_item_id = p_item_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'That checklist item is not part of this inspection.';
  END IF;
  UPDATE inspection_details
     SET result = p_result, finding_note = NULLIF(TRIM(p_note), '')
   WHERE inspection_no = p_inspection_no AND checklist_item_id = p_item_id;
END$$

-- P3 (transaction): raise a corrective action for a failed item; generates the next CA-xx id (BR4)
CREATE PROCEDURE sp_add_corrective_action(
  IN p_inspection_no VARCHAR(10), IN p_item_id VARCHAR(10), IN p_person VARCHAR(80), IN p_due DATE,
  OUT p_action_id VARCHAR(10))
BEGIN
  DECLARE v_date DATE; DECLARE v_n INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN ROLLBACK; RESIGNAL; END;

  SELECT inspection_date INTO v_date FROM inspection WHERE inspection_no = p_inspection_no;
  IF v_date IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inspection not found.';
  END IF;
  IF p_person IS NULL OR TRIM(p_person) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Responsible person is required.';
  END IF;
  IF p_due < v_date THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Due date must be on or after the inspection date.';
  END IF;

  START TRANSACTION;
    SELECT COALESCE(MAX(CAST(SUBSTRING(action_id, 4) AS UNSIGNED)), 0) + 1 INTO v_n FROM corrective_action FOR UPDATE;
    SET p_action_id = CONCAT('CA-', LPAD(v_n, 2, '0'));
    INSERT INTO corrective_action (action_id, inspection_no, checklist_item_id, responsible_person, due_date, status)
    VALUES (p_action_id, p_inspection_no, p_item_id, TRIM(p_person), p_due, 'Open');   -- trigger checks the item failed
  COMMIT;
END$$

-- P4 (transaction): change action status; Closed records the completion date (BR5)
CREATE PROCEDURE sp_update_action_status(
  IN p_action_id VARCHAR(10), IN p_status VARCHAR(20), IN p_completion DATE)
BEGIN
  DECLARE v_date DATE;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN ROLLBACK; RESIGNAL; END;

  IF p_status NOT IN ('Open','In Progress','Closed') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status must be Open, In Progress or Closed.';
  END IF;
  SELECT i.inspection_date INTO v_date
    FROM corrective_action ca JOIN inspection i ON i.inspection_no = ca.inspection_no
   WHERE ca.action_id = p_action_id;
  IF v_date IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Corrective action not found.';
  END IF;
  IF p_status = 'Closed' AND p_completion IS NOT NULL AND (p_completion < v_date OR p_completion > CURDATE()) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Completion date must be between the inspection date and today.';
  END IF;

  START TRANSACTION;
    UPDATE corrective_action
       SET status = p_status, completion_date = IF(p_status = 'Closed', p_completion, NULL)
     WHERE action_id = p_action_id;           -- trigger fills today's date if Closed and blank
  COMMIT;
END$$

-- P5 (transaction): register an inspector account + inspector record together
CREATE PROCEDURE sp_register_inspector(
  IN p_username VARCHAR(30), IN p_password_hash VARCHAR(255), IN p_full_name VARCHAR(80),
  OUT p_inspector_id VARCHAR(10))
BEGIN
  DECLARE v_n INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN ROLLBACK; RESIGNAL; END;

  IF EXISTS (SELECT 1 FROM users WHERE username = p_username) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Username is already taken.';
  END IF;

  START TRANSACTION;
    SELECT COALESCE(MAX(CAST(SUBSTRING(inspector_id, 3) AS UNSIGNED)), 0) + 1 INTO v_n FROM inspector FOR UPDATE;
    SET p_inspector_id = CONCAT('I-', LPAD(v_n, 2, '0'));
    INSERT INTO inspector (inspector_id, inspector_name) VALUES (p_inspector_id, p_full_name);
    INSERT INTO users (username, password_hash, role, inspector_id) VALUES (p_username, p_password_hash, 'Inspector', p_inspector_id);
  COMMIT;
END$$

-- P6: report - corrective actions past their due date (returns a result set)
CREATE PROCEDURE sp_overdue_actions()
BEGIN
  SELECT * FROM vw_corrective_action_detail WHERE is_overdue = 1 ORDER BY days_overdue DESC, due_date;
END$$

-- P7: report - compliance per machine (uses functions inside the procedure)
CREATE PROCEDURE sp_equipment_compliance_report()
BEGIN
  SELECT e.equipment_id, e.equipment_name, e.installation_area, e.inspection_frequency,
         (SELECT COUNT(*) FROM inspection i WHERE i.equipment_id = e.equipment_id) AS inspections,
         fn_compliance_rate(e.equipment_id) AS compliance_rate
  FROM equipment e ORDER BY e.equipment_id;
END$$

-- ============================== TRIGGERS ==============================

-- BR4: a corrective action may only be raised for a FAILED item
CREATE TRIGGER trg_corrective_action_insert
BEFORE INSERT ON corrective_action
FOR EACH ROW
BEGIN
  DECLARE v_result VARCHAR(20);
  SELECT result INTO v_result FROM inspection_details
  WHERE inspection_no = NEW.inspection_no AND checklist_item_id = NEW.checklist_item_id;
  IF v_result IS NULL OR v_result <> 'Fail' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Corrective actions can only be created for failed checklist items.';
  END IF;
END$$

-- BR5: closing stamps the completion date; reopening clears it
CREATE TRIGGER trg_corrective_action_completion
BEFORE UPDATE ON corrective_action
FOR EACH ROW
BEGIN
  IF NEW.status = 'Closed' AND NEW.completion_date IS NULL THEN
    SET NEW.completion_date = CURDATE();
  ELSEIF NEW.status <> 'Closed' THEN
    SET NEW.completion_date = NULL;
  END IF;
END$$

-- a failed item that already has corrective actions cannot be re-marked Pass / N-A
CREATE TRIGGER trg_detail_result_guard
BEFORE UPDATE ON inspection_details
FOR EACH ROW
BEGIN
  IF OLD.result = 'Fail' AND NEW.result <> 'Fail' AND
     EXISTS (SELECT 1 FROM corrective_action WHERE inspection_no = OLD.inspection_no AND checklist_item_id = OLD.checklist_item_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This failed item already has corrective actions; close/remove them first.';
  END IF;
END$$

DELIMITER ;
