-- smart_course_registration_system
-- Example inserts only. Adjust primary key values to match your environment.

-- 1. Departments
INSERT INTO departments (department_id, department_name, department_code) VALUES
(1, 'Computer Science and Engineering', 'CSE'),
(2, 'Software Engineering', 'SWE'),
(3, 'Data Science', 'DS'),
(4, 'Electrical and Electronic Engineering', 'EEE'),
(5, 'Electronic and Telecommunication Engineering', 'ETE');

-- 2. Courses
INSERT INTO courses (course_id, department_id, course_code, course_title, credit, description, status) VALUES
(101, 1, 'CSE101', 'Introduction to Programming', 3.00, 'CSE 1.1 core course', 'active'),
(102, 1, 'CSE102', 'Structured Programming Lab', 1.50, 'CSE 1.1 lab course', 'active'),
(103, 1, 'CSE103', 'Discrete Mathematics', 3.00, 'CSE 1.1 mathematics course', 'active'),
(104, 1, 'CSE104', 'Computer Fundamentals', 3.00, 'CSE 1.1 theory course', 'active'),
(111, 1, 'CSE111', 'Data Structures', 3.00, 'CSE 1.2 core course', 'active'),
(112, 1, 'CSE112', 'Data Structures Lab', 1.50, 'CSE 1.2 lab course', 'active'),
(113, 1, 'CSE113', 'Digital Logic Design', 3.00, 'CSE 1.2 hardware course', 'active'),
(114, 1, 'CSE114', 'Object Oriented Programming', 3.00, 'CSE 1.2 programming course', 'active'),
(201, 2, 'SWE101', 'Introduction to Software Engineering', 3.00, 'SWE 1.1 core course', 'active'),
(202, 2, 'SWE102', 'Programming Fundamentals', 3.00, 'SWE 1.1 core course', 'active'),
(301, 3, 'DS101', 'Introduction to Data Science', 3.00, 'DS 1.1 core course', 'active'),
(401, 4, 'EEE101', 'Basic Electrical Circuits', 3.00, 'EEE 1.1 core course', 'active'),
(501, 5, 'ETE101', 'Introduction to Telecommunication', 3.00, 'ETE 1.1 core course', 'active');

-- 3. Prerequisites
INSERT INTO course_prerequisites (prerequisite_id, course_id, prerequisite_course_id) VALUES
(1, 111, 101),
(2, 112, 102),
(3, 114, 101),
(4, 113, 104);

-- 4. Running semester example
INSERT INTO semesters (semester_id, semester_name, year, start_date, end_date, add_drop_deadline, status) VALUES
(10, 'Spring', 2026, '2026-01-10', '2026-04-25', '2026-01-31', 'running');

-- 5. Sections
INSERT INTO course_sections (
  section_id, course_id, semester_id, section_name, instructor_name, day_of_week, start_time, end_time, room_no, seat_limit, seat_taken, status
) VALUES
(1001, 101, 10, 'A', 'Dr. Hasan', 'Sunday', '09:00:00', '10:15:00', 'C-401', 40, 20, 'open'),
(1002, 102, 10, 'A', 'Ms. Nabila', 'Monday', '10:30:00', '11:45:00', 'Lab-2', 30, 18, 'open'),
(1003, 103, 10, 'B', 'Dr. Alam', 'Tuesday', '09:00:00', '10:15:00', 'C-402', 45, 44, 'open'),
(1004, 104, 10, 'A', 'Mr. Kabir', 'Wednesday', '11:00:00', '12:15:00', 'C-403', 40, 40, 'open'),
(1005, 111, 10, 'A', 'Dr. Sayeed', 'Thursday', '08:30:00', '09:45:00', 'C-404', 35, 15, 'open');

-- 6. Sample completed courses
INSERT INTO student_completed_courses (completed_id, student_id, course_id, grade) VALUES
(1, 1, 101, 'A'),
(2, 1, 102, 'A-'),
(3, 1, 103, 'B+'),
(4, 1, 104, 'B');

-- 7. Example enrollment rows for current registered courses
INSERT INTO enrollments (enrollment_id, student_id, section_id, enrollment_status, created_at) VALUES
(3001, 1, 1001, 'enrolled', '2026-01-12 10:00:00'),
(3002, 1, 1002, 'enrolled', '2026-01-12 10:05:00');

-- Note:
-- Academic semester labels such as 1.1, 1.2, 2.1, 4.3 are mapped in:
-- backend/config/academic_plan.php
-- The application uses that code-level mapping without changing the schema.
