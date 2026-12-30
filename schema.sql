PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    firstname TEXT NOT NULL CHECK (length(trim(firstname)) > 0),
    lastname TEXT NOT NULL CHECK (length(trim(lastname)) > 0),
    middlename TEXT NOT NULL DEFAULT '',
    contact TEXT NOT NULL DEFAULT '',
    address TEXT NOT NULL DEFAULT '',
    email TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (length(trim(email)) > 0),
    password TEXT NOT NULL CHECK (length(password) >= 20),
    type INTEGER NOT NULL DEFAULT 2 CHECK (type IN (1, 2)),
    avatar TEXT NOT NULL DEFAULT '',
    date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL CHECK (length(trim(title)) > 0),
    description TEXT NOT NULL DEFAULT '',
    file_json TEXT NOT NULL DEFAULT '[]',
    share_token TEXT NOT NULL UNIQUE CHECK (length(share_token) >= 16),
    user_id INTEGER NOT NULL,
    date_created TEXT NOT NULL DEFAULT (datetime('now')),
    date_updated TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_users_type ON users(type);
CREATE INDEX IF NOT EXISTS idx_users_name ON users(lastname, firstname);
CREATE INDEX IF NOT EXISTS idx_documents_user_id ON documents(user_id);
CREATE INDEX IF NOT EXISTS idx_documents_created ON documents(date_created);
CREATE INDEX IF NOT EXISTS idx_documents_share_token ON documents(share_token);

-- Seed users (passwords hashed with bcrypt; see README.md for demo login credentials)
INSERT OR IGNORE INTO users (id, firstname, lastname, middlename, contact, address, email, password, type, avatar, date_created) VALUES
(1, 'Admin', 'User', '', '+1-555-0100', 'HQ Operations Office', 'admin@admin.com', '$2y$10$AeLZImjrhHCmvVEnpKSJRuBukzN3m5PjeX8ZJKcEsD6nBBiOTyu.2', 1, '', '2026-12-28 09:00:00'),
(2, 'John', 'Smith', 'C', '+1-555-0142', '420 Market Street, Suite 300', 'jsmith@sample.com', '$2y$10$JRCvT81mq//ecrvZzsFmgeJyk/kOAqBhPRTiD8rp1ciPlTpe3vSyS', 2, '1605080820_avatar.jpg', '2026-12-29 10:30:00');

-- Seed documents (referencing existing sample files in assets/uploads/)
INSERT OR IGNORE INTO documents (id, title, description, file_json, share_token, user_id, date_created, date_updated) VALUES
(1, 'Quarterly Project Handbook', '<p>Welcome to the <b>Online Document Sharing System</b>. This sample record includes two PDF documents ready for preview, download, and secure link sharing with team members.</p><ul><li>Use the <b>Share This Document</b> button to generate a direct share URL.</li><li>Only authenticated owners and administrators can edit or delete records.</li></ul>', '["1605074220_sample (4).pdf","1605074220_sample (3).pdf"]', 'b1508c3fddc677c9f565a3aab670feed', 1, '2026-12-29 14:15:00', '2026-12-29 14:15:00'),
(2, 'Team Onboarding Reference Pack', '<h3><b>Onboarding Checklist</b></h3><p>This folder bundles starter documents for new team members, including a Word template and reference PDF.</p><ol><li>Review the attached starter guide.</li><li>Download the editable document template.</li><li>Upload completed forms via the Documents menu.</li></ol>', '["1605080340_Sample_Doc.doc","1605080340_sample_pdf_file.pdf"]', '203e2cefe84357ec4df3825ae8284966', 2, '2026-12-30 08:45:00', '2026-12-30 08:45:00');
