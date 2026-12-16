-- =====================================================================
--  Portfolio database: tables + starter content
--  Import into an empty database named portfolio_db.
--
--  WARNING: importing this again deletes your edits and starts over.
--  First login: admin / admin123 (you'll be asked to change it).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS pictures;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS experiences;
DROP TABLE IF EXISTS project_tech;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS skills;
DROP TABLE IF EXISTS profile;

-- ---------------------------------------------------------------------
-- Profile (single row, id = 1) — hero, about and contact info
-- ---------------------------------------------------------------------
CREATE TABLE profile (
    id            INT UNSIGNED NOT NULL PRIMARY KEY,
    first_name    VARCHAR(80)  NOT NULL,
    middle_name   VARCHAR(80)  NOT NULL DEFAULT '',
    last_name     VARCHAR(80)  NOT NULL,
    suffix        VARCHAR(10)  NOT NULL DEFAULT '',   -- Jr., III
    headline      VARCHAR(160) NOT NULL DEFAULT '',
    tagline       VARCHAR(255) NOT NULL DEFAULT '',
    about         TEXT,
    availability  VARCHAR(80)  NOT NULL DEFAULT 'Open to opportunities',
    city          VARCHAR(80)  NOT NULL DEFAULT '',
    country       VARCHAR(80)  NOT NULL DEFAULT '',
    email         VARCHAR(160) NOT NULL DEFAULT '',
    phone         VARCHAR(40)  NOT NULL DEFAULT '',
    avatar_url    VARCHAR(255) NOT NULL DEFAULT '',
    resume_url    VARCHAR(255) NOT NULL DEFAULT '',
    github_url    VARCHAR(255) NOT NULL DEFAULT '',
    linkedin_url  VARCHAR(255) NOT NULL DEFAULT '',
    facebook_url  VARCHAR(255) NOT NULL DEFAULT '',
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Skills / tech stack
-- icon = Devicon slug (php, mysql, laravel, tailwindcss, godot ...)
-- ---------------------------------------------------------------------
CREATE TABLE skills (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL,
    category    VARCHAR(80)  NOT NULL DEFAULT 'Tools',
    icon        VARCHAR(60)  NOT NULL DEFAULT '',
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Projects
-- ---------------------------------------------------------------------
CREATE TABLE projects (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(150) NOT NULL,
    category     VARCHAR(80)  NOT NULL DEFAULT 'Web Application',
    summary      VARCHAR(255) NOT NULL DEFAULT '',
    description  TEXT,
    role         VARCHAR(120) NOT NULL DEFAULT '',
    year         VARCHAR(20)  NOT NULL DEFAULT '',
    image_url    VARCHAR(255) NOT NULL DEFAULT '',
    github_url   VARCHAR(255) NOT NULL DEFAULT '',
    demo_url     VARCHAR(255) NOT NULL DEFAULT '',
    is_featured  TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order   INT NOT NULL DEFAULT 0,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Technologies used in each project: one row per technology
-- ---------------------------------------------------------------------
CREATE TABLE project_tech (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    project_id  INT UNSIGNED NOT NULL,
    name        VARCHAR(60)  NOT NULL,
    FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Experience / education / organizations timeline
-- ---------------------------------------------------------------------
CREATE TABLE experiences (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(150) NOT NULL,
    organization  VARCHAR(150) NOT NULL,
    type          VARCHAR(30)  NOT NULL DEFAULT 'experience',  -- education | experience | organization | award
    start_year    SMALLINT UNSIGNED NULL,
    end_year      SMALLINT UNSIGNED NULL,
    is_current    TINYINT(1)   NOT NULL DEFAULT 0,   -- 1 = still ongoing
    description   TEXT,
    sort_order    INT NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Contact form messages
-- ---------------------------------------------------------------------
CREATE TABLE messages (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    first_name  VARCHAR(80)  NOT NULL,
    last_name   VARCHAR(80)  NOT NULL DEFAULT '',
    email       VARCHAR(160) NOT NULL,
    subject     VARCHAR(160) NOT NULL DEFAULT '',
    message     TEXT NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- CMS administrators
-- Default login: admin / admin123  (the CMS forces you to change it)
-- ---------------------------------------------------------------------
CREATE TABLE admins (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username              VARCHAR(60)  NOT NULL UNIQUE,
    password_hash         VARCHAR(255) NOT NULL,
    must_change_password  TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at         DATETIME NULL,
    created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Uploaded pictures and sign-in sessions. They're kept here because an
-- online host like Vercel doesn't keep files.
-- ---------------------------------------------------------------------
CREATE TABLE pictures (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type        VARCHAR(20) NOT NULL,
    data        MEDIUMBLOB  NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessions (
    id          CHAR(64) NOT NULL PRIMARY KEY,
    data        TEXT     NOT NULL,
    expires_at  INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  Starter content — edit all of this later in the CMS
-- =====================================================================

INSERT INTO admins (username, password_hash, must_change_password) VALUES
('admin', '$2y$10$e3CJIgRe/UaTarxlivrcLun.JQoQJDjKAT4L0B5Gs2XUwRn8wWnn.', 1);

INSERT INTO profile (id, first_name, middle_name, last_name, headline, tagline, about, availability, city, country, email, phone, avatar_url) VALUES
(1,
 'Jose Nolan Gamaliel', 'B.', 'Iglesia',
 'Computer Science Student & Full-Stack Developer',
 'I build practical web systems with PHP, MySQL and JavaScript — from the database schema to the last pixel.',
 'I''m a Computer Science student at Western Mindanao State University in Zamboanga City. I like turning real workflows — HR records, procurement, cooperative operations, personal budgets — into clean, database-backed web applications. Most of my work is in PHP and MySQL, with Laravel and Tailwind CSS on team projects, and I also build games in Godot on the side.',
 'Open to internships & freelance work',
 'Zamboanga City', 'Philippines',
 '', '', 'img/profile.jpg');

INSERT INTO skills (name, category, icon, sort_order) VALUES
('PHP',          'Languages',            'php',         1),
('JavaScript',   'Languages',            'javascript',  2),
('HTML5',        'Languages',            'html5',       3),
('CSS3',         'Languages',            'css3',        4),
('SQL',          'Languages',            'azuresqldatabase', 5),
('GDScript',     'Languages',            'godot',       6),
('Laravel',      'Frameworks & Libraries','laravel',    1),
('Tailwind CSS', 'Frameworks & Libraries','tailwindcss',2),
('Bootstrap',    'Frameworks & Libraries','bootstrap',  3),
('MySQL',        'Databases',            'mysql',       1),
('MariaDB',      'Databases',            'mariadb',     2),
('Git',          'Tools & Platforms',    'git',         1),
('GitHub',       'Tools & Platforms',    'github',      2),
('Linux',        'Tools & Platforms',    'linux',       3),
('Postman',      'Tools & Platforms',    'postman',     4),
('VirtualBox',   'Tools & Platforms',    'virtualbox',  5),
('XAMPP',        'Tools & Platforms',    'apache',      6),
('Godot Engine', 'Game Development',     'godot',       1);

INSERT INTO projects (title, category, summary, description, role, year, is_featured, sort_order) VALUES
('Online Portfolio & CMS',
 'Web Application',
 'This website — a framework-free portfolio with its own CMS and REST API.',
 'A personal portfolio built without any framework. Every section (profile, skills, projects, experience) is stored in MySQL and served as JSON by a hand-written REST API that supports GET, POST, PUT and DELETE. A login-protected CMS edits the content in real time, the contact form stores messages in the database, and every endpoint is documented and tested in Postman.',
 'Solo developer', '2026', 1, 1),

('ALTSCOOP Management System',
 'Web Application',
 'Operations system for a taxi cooperative, built as a team capstone-style project.',
 'A management system for the ALTSCOOP taxi cooperative, built with my team (Group 9). It has role-based permissions so the General Manager, unit owners and drivers each see only what they need, plus database-backed pages and forms for the cooperative''s records. Presented to a defense panel in late 2026.',
 'Team project — developer', '2026', 1, 2),

('IntelliProc',
 'Web Application',
 'Procurement management system for PhilHealth Regional Office IX.',
 'A procurement management system that puts a Laravel + MySQL backend behind a finished frontend and completes the procurement workflow end to end, built in planned phases from an initial audit to a working system.',
 'Backend developer', '2026', 1, 3),

('Employee Management System',
 'Web Application',
 'HR system for managing government employee records.',
 'A PHP and MySQL employee management system for government HR — employee records and administrative pages — developed with PHP running in WSL and the database hosted in a VirtualBox virtual machine.',
 'Solo developer', '2026', 0, 4),

('Monthly Budget & Expense Tracker',
 'Web Application',
 'Track a monthly peso budget and every expense against it.',
 'A lightweight budget tracker for setting a monthly budget in pesos and recording expenses by category, built in plain PHP and MySQL and run inside a Linux virtual machine.',
 'Solo developer', '2026', 0, 5),

('Chef Fungus',
 'Game Development',
 'A kitchen cooking game made in Godot.',
 'A cooking game where you run a kitchen: move between stations, prepare food items and deal with rats getting in the way. Built in the Godot engine with a station and item system written in GDScript.',
 'Game developer', '2026', 1, 6),

('StyleSync',
 'Startup Venture',
 'Discovery app for local indie fashion brands.',
 'A team startup venture in the Wadhwani Foundation Ignite program: an app that helps shoppers discover local indie fashion brands. Covers customer discovery, the business model and the product concept.',
 'Co-founder (team)', '2026', 0, 7);

INSERT INTO project_tech (project_id, name) VALUES
(1, 'PHP'),
(1, 'MySQL'),
(1, 'JavaScript'),
(1, 'CSS'),
(1, 'REST API'),
(1, 'Postman'),
(2, 'Laravel'),
(2, 'Tailwind CSS'),
(2, 'MySQL'),
(2, 'XAMPP'),
(3, 'Laravel'),
(3, 'MySQL'),
(3, 'PHP'),
(3, 'JavaScript'),
(4, 'PHP'),
(4, 'MySQL'),
(4, 'JavaScript'),
(4, 'VirtualBox'),
(5, 'PHP'),
(5, 'MySQL'),
(5, 'CSS'),
(6, 'Godot Engine'),
(6, 'GDScript'),
(7, 'Product Design'),
(7, 'Customer Discovery');

INSERT INTO experiences (title, organization, type, start_year, end_year, is_current, description, sort_order) VALUES
('BS Computer Science',
 'Western Mindanao State University',
 'education', NULL, NULL, 1,
 'Coursework in software engineering, databases, web development and algorithms. Zamboanga City, Philippines.',
 1),
('Startup Team Member — StyleSync',
 'Wadhwani Foundation Ignite Venture Program',
 'organization', 2026, 2026, 0,
 'Building and validating a startup idea with a team through the Ignite venture program.',
 2),
('Developer — ALTSCOOP Management System',
 'Group 9 Team Project',
 'experience', 2026, 2026, 0,
 'Built role-based access control and database-backed modules for a taxi cooperative and presented the system to a defense panel.',
 3);
