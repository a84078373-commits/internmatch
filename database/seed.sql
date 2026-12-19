-- Seed data for InternMatch demo accounts and sample internships
USE internmatch;

-- Password for all demo accounts: password123
-- hash generated with password_hash('password123', PASSWORD_DEFAULT)

-- Password for all demo accounts: password123
INSERT INTO users (id, email, password_hash, role, first_name, last_name, phone) VALUES
(1, 'admin@internmatch.sa', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'admin', 'Lamia', 'Al-Harbi', '0500000001'),
(2, 'sarah@uoh.edu.sa', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'student', 'Sarah', 'Almutairi', '0500000002'),
(3, 'noura@uoh.edu.sa', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'student', 'Noura', 'Alharbi', '0500000003'),
(4, 'layan@uoh.edu.sa', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'student', 'Layan', 'Mohammed', '0500000004'),
(5, 'reem@uoh.edu.sa', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'student', 'Reem', 'Alshammari', '0500000005'),
(6, 'hr@technova.sa', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'company', 'HR', 'TechNova', '0112000001'),
(7, 'careers@stc.com.sa', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'company', 'Talent', 'stc', '0112000002'),
(8, 'internships@microsoft.com', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'company', 'Campus', 'Microsoft', '0112000003'),
(9, 'university@internmatch.sa', '$2y$10$BTmtW18z5r7H0KULN3VtMejMHCSJBMTXpmKBf4r9seU/MI9kjpSzW', 'admin', 'Wejdan', 'Almutairi', '0500000006');

INSERT INTO admins (user_id, department, title) VALUES
(1, 'College of Computer Science and Engineering', 'Academic Supervisor'),
(9, 'Internship Coordination Office', 'Internship Coordinator');

INSERT INTO students (user_id, university, major, degree_level, gpa, graduation_year, bio, interests, location, profile_completion) VALUES
(2, 'University of Hail', 'Computer Science', 'Bachelor', 3.75, 2026,
 'CS student interested in full-stack development, UI/UX, and data analysis.',
 'web development, design, data analytics', 'Hail, Saudi Arabia', 87),
(3, 'University of Hail', 'Computer Science', 'Bachelor', 3.60, 2027,
 'Passionate about React, Node.js, and building practical web applications.',
 'software engineering, APIs, cloud', 'Riyadh, Saudi Arabia', 78),
(4, 'University of Hail', 'Information Systems', 'Bachelor', 3.82, 2026,
 'Focused on business intelligence, SQL, and dashboard storytelling.',
 'data analytics, BI, Power BI', 'Jeddah, Saudi Arabia', 82),
(5, 'University of Hail', 'Software Engineering', 'Bachelor', 3.70, 2027,
 'Building cloud-ready applications with Python and modern DevOps practices.',
 'python, aws, backend systems', 'Hail, Saudi Arabia', 75);

INSERT INTO companies (user_id, company_name, industry, website, description, location, logo_initials, is_verified) VALUES
(6, 'TechNova', 'Software & Product', 'https://technova.sa',
 'Saudi product company building digital experiences for education and enterprise.',
 'Riyadh, Saudi Arabia', 'TN', 1),
(7, 'stc', 'Telecommunications', 'https://stc.com.sa',
 'Leading telecom and digital services provider across the Kingdom.',
 'Riyadh, Saudi Arabia', 'stc', 1),
(8, 'Microsoft', 'Technology', 'https://microsoft.com',
 'Global technology company offering student internship programs in data and cloud.',
 'Riyadh, Saudi Arabia', 'M', 1);

INSERT INTO skills (name, category) VALUES
('JavaScript', 'software'),
('React', 'software'),
('Node.js', 'software'),
('PHP', 'software'),
('Python', 'software'),
('SQL', 'data'),
('Power BI', 'data'),
('Excel', 'data'),
('Data Analysis', 'data'),
('Data Visualization', 'data'),
('UI Design', 'design'),
('Figma', 'design'),
('User Research', 'design'),
('Prototyping', 'design'),
('APIs', 'software'),
('Git', 'software'),
('AWS', 'cloud'),
('Agile', 'soft'),
('Communication', 'soft'),
('Problem Solving', 'soft');

-- Sarah skills
INSERT INTO student_skills (student_id, skill_id, proficiency)
SELECT 1, id, 'advanced' FROM skills WHERE name IN ('JavaScript','React','UI Design','Figma','SQL','Data Analysis','Git','Communication');

-- Noura skills
INSERT INTO student_skills (student_id, skill_id, proficiency)
SELECT 2, id, 'advanced' FROM skills WHERE name IN ('JavaScript','React','Node.js','APIs','Git','Problem Solving');

-- Layan skills
INSERT INTO student_skills (student_id, skill_id, proficiency)
SELECT 3, id, 'advanced' FROM skills WHERE name IN ('SQL','Power BI','Excel','Data Analysis','Data Visualization','Python');

-- Reem skills
INSERT INTO student_skills (student_id, skill_id, proficiency)
SELECT 4, id, 'advanced' FROM skills WHERE name IN ('Python','AWS','APIs','Git','SQL','Agile');

INSERT INTO internships (company_id, title, description, requirements, location, work_type, category, duration_weeks, stipend, seats, status) VALUES
(1, 'Frontend Developer Intern',
 'Build reliable customer-facing features with an experienced engineering team using modern web development practices.',
 'Familiarity with JavaScript, React, APIs, and Git. Strong communication skills.',
 'Riyadh, Saudi Arabia', 'onsite', 'software', 12, 'Paid', 4, 'active'),
(1, 'Product Design Intern',
 'Join a collaborative product design team and help shape accessible, intuitive experiences.',
 'UI Design, Figma, User Research, and Prototyping experience preferred.',
 'Remote', 'remote', 'design', 12, 'Paid', 2, 'active'),
(2, 'Software Engineering Intern',
 'Contribute to large-scale telecom digital products and learn enterprise engineering workflows.',
 'JavaScript, React, APIs, Git, and problem-solving mindset.',
 'Riyadh, Saudi Arabia', 'onsite', 'software', 10, 'Paid', 6, 'active'),
(3, 'Data Analyst Intern',
 'Turn business data into clear insights, build dashboards, and partner with teams to improve decisions.',
 'Excel, SQL, Power BI, and Data Visualization skills required.',
 'Riyadh, Saudi Arabia', 'hybrid', 'data', 12, 'Paid', 3, 'active'),
(3, 'Business Intelligence Intern',
 'Work with operational data and create reporting solutions that help teams serve customers effectively.',
 'SQL, Python, Data Analysis, and Agile collaboration.',
 'Jeddah, Saudi Arabia', 'hybrid', 'data', 12, 'Paid', 3, 'active'),
(1, 'Backend Developer Intern',
 'Design and implement APIs and services that power TechNova products.',
 'PHP or Node.js, SQL, APIs, Git.',
 'Riyadh, Saudi Arabia', 'hybrid', 'software', 12, 'Paid', 2, 'active');

-- Map internship required skills
INSERT INTO internship_skills (internship_id, skill_id)
SELECT 1, id FROM skills WHERE name IN ('JavaScript','React','APIs','Git');

INSERT INTO internship_skills (internship_id, skill_id)
SELECT 2, id FROM skills WHERE name IN ('UI Design','Figma','User Research','Prototyping');

INSERT INTO internship_skills (internship_id, skill_id)
SELECT 3, id FROM skills WHERE name IN ('JavaScript','React','APIs','Git');

INSERT INTO internship_skills (internship_id, skill_id)
SELECT 4, id FROM skills WHERE name IN ('Excel','SQL','Power BI','Data Visualization');

INSERT INTO internship_skills (internship_id, skill_id)
SELECT 5, id FROM skills WHERE name IN ('SQL','Python','Data Analysis','Agile');

INSERT INTO internship_skills (internship_id, skill_id)
SELECT 6, id FROM skills WHERE name IN ('PHP','Node.js','SQL','APIs','Git');

INSERT INTO applications (student_id, internship_id, cover_letter, status, applied_at) VALUES
(1, 2, 'I am excited to contribute to product design with my Figma and UI skills.', 'shortlisted', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(1, 4, 'My SQL and analytics coursework prepared me for this data analyst role.', 'review', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(1, 5, 'I enjoy turning data into decisions and would love to join the BI team.', 'accepted', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(1, 3, 'I am building modern web skills and would value this engineering internship.', 'rejected', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(2, 1, 'React and Node experience make me a strong fit for frontend work.', 'pending', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, 4, 'Power BI dashboards are my specialty.', 'shortlisted', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 5, 'Python and AWS projects align with this BI internship.', 'review', DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO saved_internships (student_id, internship_id) VALUES
(1, 5), (1, 1), (2, 1), (3, 4);

INSERT INTO cvs (student_id, original_name, stored_name, mime_type, file_size, extracted_text, extracted_skills, is_public) VALUES
(1, 'sarah_cv.txt', 'sample_sarah.txt', 'text/plain', 220,
 'Sarah Almutairi Computer Science. Skills: JavaScript, React, Figma, UI Design, SQL, Data Analysis, Git, Communication.',
 'JavaScript, React, Figma, UI Design, SQL, Data Analysis, Git, Communication', 1),
(2, 'noura_cv.txt', 'sample_noura.txt', 'text/plain', 160,
 'Noura Alharbi. Skills: JavaScript, React, Node.js, APIs, Git, Problem Solving.',
 'JavaScript, React, Node.js, APIs, Git, Problem Solving', 1);
