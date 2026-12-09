-- Operator-run DDL, never run using the runtime account.
-- Empty staging schema only. No cross-schema grants or foreign keys.
CREATE TABLE vault_document (
 owner_id INT NOT NULL,
 document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 next_version INT UNSIGNED NOT NULL DEFAULT 1,
 PRIMARY KEY(owner_id,document_id)
) ENGINE=InnoDB;
CREATE TABLE vault_quota (
 owner_id INT NOT NULL PRIMARY KEY,
 reserved_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
 reserved_objects INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE vault_object (
 id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
 owner_id INT NOT NULL,
 document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 version_no INT UNSIGNED NOT NULL,
 size_bytes INT UNSIGNED NOT NULL,
 key_version SMALLINT UNSIGNED NOT NULL,
 state VARCHAR(16) NOT NULL,
 mime VARCHAR(64) NOT NULL,
 scan_state VARCHAR(20) NOT NULL,
 scanned_at DATETIME DEFAULT NULL,
 scan_attempts INT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL,
 UNIQUE KEY vault_owner_object(owner_id,document_id,id),
 UNIQUE KEY vault_version(owner_id,document_id,version_no),
 CONSTRAINT isolated_document_fk FOREIGN KEY(owner_id,document_id) REFERENCES vault_document(owner_id,document_id),
 CONSTRAINT isolated_quota_fk FOREIGN KEY(owner_id) REFERENCES vault_quota(owner_id)
) ENGINE=InnoDB;
CREATE TABLE vault_selection (
 owner_id INT NOT NULL,
 document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 revision INT NOT NULL,
 object_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
 PRIMARY KEY(owner_id,document_id),
 CONSTRAINT isolated_selection_doc_fk FOREIGN KEY(owner_id,document_id) REFERENCES vault_document(owner_id,document_id),
 CONSTRAINT isolated_selection_obj_fk FOREIGN KEY(owner_id,document_id,object_id) REFERENCES vault_object(owner_id,document_id,id)
) ENGINE=InnoDB;
CREATE TABLE vault_selection_event (
 owner_id INT NOT NULL,
 document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 revision INT NOT NULL,
 object_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at DATETIME NOT NULL,
 PRIMARY KEY(owner_id,document_id,revision),
 CONSTRAINT isolated_selection_event_fk FOREIGN KEY(owner_id,document_id,object_id) REFERENCES vault_object(owner_id,document_id,id)
) ENGINE=InnoDB;
CREATE TABLE vault_scan_event (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 owner_id INT NOT NULL,
 document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 object_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 verdict VARCHAR(20) NOT NULL,
 created_at DATETIME NOT NULL,
 CONSTRAINT isolated_scan_event_fk FOREIGN KEY(owner_id,document_id,object_id) REFERENCES vault_object(owner_id,document_id,id)
) ENGINE=InnoDB;
