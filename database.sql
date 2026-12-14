-- =====================================================================
-- Equipment Inspection and Compliance Monitoring  |  IT30 Midterm
-- File 1 of 2: schema + seed data.  Run THIS first, then database_objects.sql
-- =====================================================================
DROP DATABASE IF EXISTS equipment_inspection;
CREATE DATABASE equipment_inspection CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE equipment_inspection;

-- BR1: unique equipment ID, type, installation area, inspection frequency
CREATE TABLE equipment (
  equipment_id         VARCHAR(10)  NOT NULL,
  equipment_name       VARCHAR(80)  NOT NULL,
  equipment_type       VARCHAR(50)  NOT NULL,
  installation_area    VARCHAR(50)  NOT NULL,
  inspection_frequency VARCHAR(20)  NOT NULL DEFAULT 'Monthly',
  CONSTRAINT chk_frequency CHECK (inspection_frequency IN ('Daily','Weekly','Monthly','Quarterly')),
  PRIMARY KEY (equipment_id)
) ENGINE=InnoDB;

CREATE TABLE inspector (
  inspector_id   VARCHAR(10) NOT NULL,
  inspector_name VARCHAR(80) NOT NULL,
  PRIMARY KEY (inspector_id)
) ENGINE=InnoDB;

CREATE TABLE checklist_item (
  checklist_item_id   VARCHAR(10)  NOT NULL,
  checklist_item_name VARCHAR(120) NOT NULL,
  PRIMARY KEY (checklist_item_id),
  UNIQUE KEY uq_item_name (checklist_item_name)
) ENGINE=InnoDB;

-- BR2: unique inspection number, date, equipment ID, inspector
CREATE TABLE inspection (
  inspection_no   VARCHAR(10) NOT NULL,
  inspection_date DATE        NOT NULL,
  equipment_id    VARCHAR(10) NOT NULL,
  inspector_id    VARCHAR(10) NOT NULL,
  PRIMARY KEY (inspection_no),
  CONSTRAINT fk_insp_equipment FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_insp_inspector FOREIGN KEY (inspector_id) REFERENCES inspector(inspector_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- BR3: each item records Pass / Fail / Not Applicable and a note
CREATE TABLE inspection_details (
  inspection_no     VARCHAR(10) NOT NULL,
  checklist_item_id VARCHAR(10) NOT NULL,
  result            ENUM('Pass','Fail','Not Applicable') NOT NULL,
  finding_note      TEXT NULL,
  PRIMARY KEY (inspection_no, checklist_item_id),
  CONSTRAINT fk_det_inspection FOREIGN KEY (inspection_no) REFERENCES inspection(inspection_no) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_det_item FOREIGN KEY (checklist_item_id) REFERENCES checklist_item(checklist_item_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- BR4 + BR5: corrective actions come from failed items; status and completion date
CREATE TABLE corrective_action (
  action_id          VARCHAR(10) NOT NULL,
  inspection_no      VARCHAR(10) NOT NULL,
  checklist_item_id  VARCHAR(10) NOT NULL,
  responsible_person VARCHAR(80) NOT NULL,
  due_date           DATE        NOT NULL,
  status             ENUM('Open','In Progress','Closed') NOT NULL DEFAULT 'Open',
  completion_date    DATE NULL,
  PRIMARY KEY (action_id),
  CONSTRAINT fk_ca_detail FOREIGN KEY (inspection_no, checklist_item_id)
    REFERENCES inspection_details(inspection_no, checklist_item_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_ca_closure CHECK (
    (status = 'Closed' AND completion_date IS NOT NULL) OR (status <> 'Closed' AND completion_date IS NULL))
) ENGINE=InnoDB;

-- Authentication / RBAC table (supports the web app; not part of the 3NF business ERD)
CREATE TABLE users (
  user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(30)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('Admin','Inspector') NOT NULL DEFAULT 'Inspector',
  inspector_id  VARCHAR(10) NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_username (username),
  UNIQUE KEY uq_user_inspector (inspector_id),
  CONSTRAINT fk_user_inspector FOREIGN KEY (inspector_id) REFERENCES inspector(inspector_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------- SEED DATA -------------------------------
-- NOTE: replace with your exact UNF dataset values if they differ.
INSERT INTO equipment VALUES
 ('EQ-01','Filling Machine','Filler','Line A','Weekly'),
 ('EQ-02','Conveyor','Conveyor','Line B','Monthly'),
 ('EQ-03','Sealer','Sealer','Line C','Weekly');

INSERT INTO inspector VALUES ('I-01','Maya Cruz'),('I-02','Ben Ong');

INSERT INTO checklist_item VALUES
 ('CK-01','Emergency stop functional'),
 ('CK-02','Guard in place'),
 ('CK-03','Lubrication level adequate'),
 ('CK-04','No visible leaks'),
 ('CK-05','Belt tension correct');

INSERT INTO inspection VALUES
 ('INS-01','2026-09-01','EQ-01','I-01'),
 ('INS-02','2026-09-03','EQ-02','I-02'),
 ('INS-03','2026-09-05','EQ-03','I-01');

INSERT INTO inspection_details VALUES
 ('INS-01','CK-01','Pass',NULL),
 ('INS-01','CK-02','Fail','Guard loose on left side'),
 ('INS-01','CK-04','Fail','Oil leak near nozzle'),
 ('INS-02','CK-01','Pass',NULL),
 ('INS-02','CK-05','Fail','Belt slightly slack'),
 ('INS-02','CK-03','Not Applicable','Sealed bearings'),
 ('INS-03','CK-01','Pass',NULL),
 ('INS-03','CK-02','Pass',NULL);

INSERT INTO corrective_action VALUES
 ('CA-01','INS-01','CK-02','Tech Lead Ramos','2026-09-10','Open',NULL),
 ('CA-02','INS-01','CK-04','Tech Lead Ramos','2026-09-12','In Progress',NULL),
 ('CA-03','INS-02','CK-05','Maintenance Dept','2026-09-15','Closed','2026-09-14');

-- Demo accounts (bcrypt):  admin / Admin@12345    maya / Inspector@123
INSERT INTO users (username, password_hash, role, inspector_id) VALUES
 ('admin','$2y$10$n3GjtBgz4JF6BE4ase0h4uy0cJHHsXRtjHsmBQ0Gk12W3..1VsrfC','Admin',NULL),
 ('maya','$2y$10$eZwqGHbtf16LsCnEfXbl3eC745yO0tX0CtviZs1Ftw/ao7iosFMH2','Inspector','I-01');
