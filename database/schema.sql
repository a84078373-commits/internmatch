-- InternMatch: Internship Recommendation Platform
-- Database schema aligned with Final Report (FR1–FR15)

CREATE DATABASE IF NOT EXISTS internmatch
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE internmatch;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS recommendations;
DROP TABLE IF EXISTS saved_internships;
DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS internship_skills;
DROP TABLE IF EXISTS student_skills;
DROP TABLE IF EXISTS skills;
DROP TABLE IF EXISTS internships;
DROP TABLE IF EXISTS cvs;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS companies;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Base user accounts (Student / Company / Admin)
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(191) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student', 'company', 'admin') NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role (role),
  INDEX idx_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  university VARCHAR(191) NULL DEFAULT 'University of Hail',
  major VARCHAR(150) NULL,
  degree_level VARCHAR(50) NULL DEFAULT 'Bachelor',
  gpa DECIMAL(3,2) NULL,
  graduation_year YEAR NULL,
  bio TEXT NULL,
  interests TEXT NULL,
  location VARCHAR(150) NULL,
  profile_completion TINYINT UNSIGNED NOT NULL DEFAULT 20,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE companies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  company_name VARCHAR(191) NOT NULL,
  industry VARCHAR(120) NULL,
  website VARCHAR(255) NULL,
  description TEXT NULL,
  location VARCHAR(150) NULL,
  logo_initials VARCHAR(10) NULL,
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  department VARCHAR(150) NULL,
  title VARCHAR(150) NULL DEFAULT 'Academic Supervisor',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE skills (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  category VARCHAR(80) NULL
) ENGINE=InnoDB;

CREATE TABLE student_skills (
  student_id INT UNSIGNED NOT NULL,
  skill_id INT UNSIGNED NOT NULL,
  proficiency ENUM('beginner', 'intermediate', 'advanced') NOT NULL DEFAULT 'intermediate',
  PRIMARY KEY (student_id, skill_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cvs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  extracted_text MEDIUMTEXT NULL,
  extracted_skills TEXT NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 0,
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  INDEX idx_cvs_student (student_id)
) ENGINE=InnoDB;

CREATE TABLE internships (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id INT UNSIGNED NOT NULL,
  title VARCHAR(191) NOT NULL,
  description TEXT NOT NULL,
  requirements TEXT NULL,
  location VARCHAR(150) NOT NULL,
  work_type ENUM('remote', 'onsite', 'hybrid') NOT NULL DEFAULT 'onsite',
  category VARCHAR(80) NOT NULL DEFAULT 'software',
  duration_weeks TINYINT UNSIGNED NULL DEFAULT 12,
  stipend VARCHAR(80) NULL DEFAULT 'Paid',
  seats INT UNSIGNED NOT NULL DEFAULT 5,
  status ENUM('draft', 'active', 'closed') NOT NULL DEFAULT 'active',
  posted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closes_at DATE NULL,
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  INDEX idx_internships_status (status),
  INDEX idx_internships_category (category),
  INDEX idx_internships_title (title)
) ENGINE=InnoDB;

CREATE TABLE internship_skills (
  internship_id INT UNSIGNED NOT NULL,
  skill_id INT UNSIGNED NOT NULL,
  is_required TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (internship_id, skill_id),
  FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE,
  FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  internship_id INT UNSIGNED NOT NULL,
  cover_letter TEXT NULL,
  status ENUM('pending', 'review', 'shortlisted', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_student_internship (student_id, internship_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE,
  INDEX idx_applications_status (status)
) ENGINE=InnoDB;

CREATE TABLE recommendations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  internship_id INT UNSIGNED NOT NULL,
  match_score DECIMAL(5,2) NOT NULL,
  skill_score DECIMAL(5,2) NOT NULL DEFAULT 0,
  experience_score DECIMAL(5,2) NOT NULL DEFAULT 0,
  interest_score DECIMAL(5,2) NOT NULL DEFAULT 0,
  explanation TEXT NULL,
  generated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rec_student_internship (student_id, internship_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE,
  INDEX idx_rec_score (match_score)
) ENGINE=InnoDB;

CREATE TABLE saved_internships (
  student_id INT UNSIGNED NOT NULL,
  internship_id INT UNSIGNED NOT NULL,
  saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (student_id, internship_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE
) ENGINE=InnoDB;
