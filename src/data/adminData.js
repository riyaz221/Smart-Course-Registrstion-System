export const admin_profile = {
  full_name: 'Saiful Islam Riyaz',
  email: 'admin@scrs.com',
  phone: '+8801711223344',
  role: 'admin'
};

export const manage_students = [
  { full_name: 'Mahmudul Hasan', student_id_no: '2021-1-60-123', email: 'mahmudul@uni.edu', department_name: 'Computer Science and Engineering', semester: 'Spring 2026', advisor_name: 'Dr. Farhana Rahman', cgpa: 3.61, status: 'active' },
  { full_name: 'Tasnim Jahan', student_id_no: '2021-1-60-156', email: 'tasnim@uni.edu', department_name: 'Computer Science and Engineering', semester: 'Spring 2026', advisor_name: 'Dr. Farhana Rahman', cgpa: 3.44, status: 'active' }
];

export const manage_advisors = [
  { full_name: 'Dr. Farhana Rahman', email: 'farhana@uni.edu', department_name: 'Computer Science and Engineering', designation: 'Associate Professor', status: 'active' },
  { full_name: 'Dr. Imran Hossain', email: 'imran@uni.edu', department_name: 'Electrical and Electronic Engineering', designation: 'Professor', status: 'active' }
];

export const manage_courses = [
  { course_code: 'CSE311', course_title: 'Database Systems', credit: 3.0, department_name: 'Computer Science and Engineering', description: 'Relational model, SQL, transaction and indexing.', status: 'active', prerequisite: 'CSE221' },
  { course_code: 'CSE331', course_title: 'Computer Networks', credit: 3.0, department_name: 'Computer Science and Engineering', description: 'Networking layers, routing, congestion control.', status: 'active', prerequisite: 'CSE220' }
];

export const manage_sections = [
  { course_code: 'CSE311', semester_name: 'Spring', year: 2026, section_name: 'A', instructor_name: 'Dr. Rezaul Karim', room_no: 'AB4-701', day_of_week: 'Sunday', start_time: '10:00', end_time: '11:30', seat_limit: 40, seat_taken: 35, status: 'open' },
  { course_code: 'CSE327', semester_name: 'Spring', year: 2026, section_name: 'B', instructor_name: 'Dr. Nusrat Jahan', room_no: 'AB4-505', day_of_week: 'Tuesday', start_time: '12:00', end_time: '13:30', seat_limit: 35, seat_taken: 35, status: 'full' }
];

export const manage_departments = [
  { department_name: 'Computer Science and Engineering', department_code: 'CSE' },
  { department_name: 'Electrical and Electronic Engineering', department_code: 'EEE' }
];

export const manage_semesters = [
  { semester_name: 'Spring', year: 2026, start_date: '2026-01-10', end_date: '2026-05-10', add_drop_deadline: '2026-03-12', status: 'active' },
  { semester_name: 'Fall', year: 2026, start_date: '2026-08-15', end_date: '2026-12-20', add_drop_deadline: '2026-09-15', status: 'upcoming' }
];

export const seat_management = manage_sections.map((item) => ({
  course_code: item.course_code,
  course_title: item.course_code === 'CSE311' ? 'Database Systems' : 'Software Engineering',
  section_name: item.section_name,
  seat_limit: item.seat_limit,
  seat_taken: item.seat_taken,
  available_seat: item.seat_limit - item.seat_taken,
  status: item.status
}));

export const recent_registrations = [
  { student_id_no: '2021-1-60-123', course_code: 'CSE311', section_name: 'A', registered_at: '2026-03-06 10:02' },
  { student_id_no: '2021-1-60-156', course_code: 'CSE327', section_name: 'B', registered_at: '2026-03-06 10:30' }
];

export const recent_registration_requests = [
  { student_name: 'Saiful Islam Riyaz', student_id_no: '2021-1-60-199', course_code: 'CSE102', course_title: 'Structured Programming', section_name: 'A', request_type: 'add', request_status: 'pending', requested_at: '2026-03-08 10:30' },
  { student_name: 'Karim Uddin', student_id_no: '2021-1-60-188', course_code: 'CSE104', course_title: 'Discrete Mathematics', section_name: 'B', request_type: 'drop', request_status: 'approved', requested_at: '2026-03-07 11:10' },
  { student_name: 'Nabila Sultana', student_id_no: '2021-1-60-175', course_code: 'CSE311', course_title: 'Database Systems', section_name: 'A', request_type: 'add', request_status: 'rejected', requested_at: '2026-03-07 13:00' }
];

export const admin_notifications = [
  { notification_id: 101, title: 'Seat Update', message: 'CSE327 section B is now full.', created_at: '2026-03-06 11:10' },
  { notification_id: 102, title: 'Deadline Reminder', message: 'Add/drop deadline is March 12, 2026.', created_at: '2026-03-05 08:00' },
  { notification_id: 103, title: 'Welcome to Smart Course Registration System', message: 'Spring 2026 advising and registration activities are now active.', created_at: '2026-03-04 09:30' },
  { notification_id: 104, title: 'New Course Sections Added', message: 'New sections for CSE311 and CSE331 were added successfully.', created_at: '2026-03-03 15:00' }
];

export const admin_activity_logs = [
  { admin_name: 'Saiful Islam Riyaz', action: 'Added Course CSE105', action_time: '10:30 AM' },
  { admin_name: 'Saiful Islam Riyaz', action: 'Created Section A for CSE311', action_time: '11:10 AM' },
  { admin_name: 'Saiful Islam Riyaz', action: 'Published add/drop deadline notice', action_time: '12:20 PM' }
];

export const report_course_wise = [
  { course_code: 'CSE311', course_title: 'Database Systems', total_students: 35 },
  { course_code: 'CSE331', course_title: 'Computer Networks', total_students: 20 }
];

export const report_student_summary = [
  { student_id_no: '2021-1-60-123', full_name: 'Mahmudul Hasan', total_registered_courses: 2, total_credits: 6 },
  { student_id_no: '2021-1-60-156', full_name: 'Tasnim Jahan', total_registered_courses: 3, total_credits: 9 }
];

export const report_semester_wise = [
  { semester_name: 'Spring', year: 2026, total_requests: 328, approved_requests: 271, rejected_requests: 32, pending_requests: 25 }
];
