const users = [
  { user_id: 1, full_name: 'Mahmudul Hasan', email: 'student@scrs.com', role: 'student' },
  { user_id: 2, full_name: 'Dr. Farhana Rahman', email: 'advisor@scrs.com', role: 'advisor' },
  { user_id: 3, full_name: 'Saiful Islam Riyaz', email: 'admin@scrs.com', role: 'admin' }
];

const departments = [
  { department_id: 1, department_name: 'Computer Science and Engineering', department_code: 'CSE' },
  { department_id: 2, department_name: 'Electrical and Electronic Engineering', department_code: 'EEE' }
];

const advisors = [
  { advisor_id: 1, user_id: 2, full_name: 'Dr. Farhana Rahman', department_name: 'Computer Science and Engineering' }
];

const students = [
  { student_id: 1, user_id: 1, student_id_no: '2021-1-60-123', department_id: 1, advisor_id: 1, semester: 'Spring', year: 2026 }
];

const semesters = [
  { semester_id: 1, semester_name: 'Spring', year: 2026, status: 'active' },
  { semester_id: 2, semester_name: 'Fall', year: 2026, status: 'upcoming' }
];

const courses = [
  { course_id: 1, course_code: 'CSE221', course_title: 'Data Structures', credit: 3.0, department_id: 1 },
  { course_id: 2, course_code: 'CSE311', course_title: 'Database Systems', credit: 3.0, department_id: 1 },
  { course_id: 3, course_code: 'CSE327', course_title: 'Software Engineering', credit: 3.0, department_id: 1 },
  { course_id: 4, course_code: 'CSE331', course_title: 'Computer Networks', credit: 3.0, department_id: 1 }
];

const course_sections = [
  {
    section_id: 501,
    course_code: 'CSE311',
    course_title: 'Database Systems',
    credit: 3.0,
    section_name: 'A',
    instructor_name: 'Dr. Rezaul Karim',
    day_of_week: 'Sunday',
    start_time: '10:00',
    end_time: '11:30',
    room_no: 'AB4-701',
    seat_limit: 40,
    seat_taken: 35,
    semester_name: 'Spring',
    year: 2026
  },
  {
    section_id: 502,
    course_code: 'CSE327',
    course_title: 'Software Engineering',
    credit: 3.0,
    section_name: 'B',
    instructor_name: 'Dr. Nusrat Jahan',
    day_of_week: 'Tuesday',
    start_time: '12:00',
    end_time: '13:30',
    room_no: 'AB4-505',
    seat_limit: 35,
    seat_taken: 35,
    semester_name: 'Spring',
    year: 2026
  },
  {
    section_id: 503,
    course_code: 'CSE331',
    course_title: 'Computer Networks',
    credit: 3.0,
    section_name: 'C',
    instructor_name: 'Dr. Sajal Ahmed',
    day_of_week: 'Monday',
    start_time: '09:00',
    end_time: '10:30',
    room_no: 'AB4-403',
    seat_limit: 45,
    seat_taken: 20,
    semester_name: 'Spring',
    year: 2026
  }
];

const student_completed_courses = [
  { student_id: 1, course_code: 'CSE221', course_title: 'Data Structures', grade: 'A-' }
];

const registration_requests = [
  { request_id: 9001, student_id: 1, request_type: 'add', request_status: 'pending', advisor_comment: '', requested_at: '2026-03-06 09:20' },
  { request_id: 9002, student_id: 1, request_type: 'drop', request_status: 'approved', advisor_comment: 'Approved after seat adjustment.', requested_at: '2026-03-01 11:00' },
  { request_id: 9003, student_id: 1, request_type: 'add', request_status: 'rejected', advisor_comment: 'Time clash with CSE331.', requested_at: '2026-02-22 14:15' }
];

const registration_request_details = [
  { request_id: 9001, section_id: 501, course_code: 'CSE311', course_title: 'Database Systems', section_name: 'A' },
  { request_id: 9002, section_id: 521, course_code: 'CSE313', course_title: 'Operating Systems', section_name: 'D' },
  { request_id: 9003, section_id: 503, course_code: 'CSE331', course_title: 'Computer Networks', section_name: 'C' }
];

const enrollments = [
  {
    enrollment_id: 3001,
    student_id: 1,
    course_code: 'CSE331',
    course_title: 'Computer Networks',
    credit: 3.0,
    section_name: 'C',
    instructor_name: 'Dr. Sajal Ahmed',
    day_of_week: 'Monday',
    start_time: '09:00',
    end_time: '10:30',
    room_no: 'AB4-403',
    enrollment_status: 'approved'
  },
  {
    enrollment_id: 3002,
    student_id: 1,
    course_code: 'CSE341',
    course_title: 'Microprocessors',
    credit: 3.0,
    section_name: 'A',
    instructor_name: 'Dr. Kamrul Islam',
    day_of_week: 'Wednesday',
    start_time: '11:00',
    end_time: '12:30',
    room_no: 'AB3-301',
    enrollment_status: 'approved'
  }
];

const notifications = [
  { notification_id: 1, user_id: 1, title: 'Request Submitted', message: 'Your add request for CSE311 has been submitted.', is_read: false, created_at: '2026-03-06 09:21' },
  { notification_id: 2, user_id: 1, title: 'Drop Request Approved', message: 'Your drop request for CSE313 is approved.', is_read: true, created_at: '2026-03-02 10:10' },
  { notification_id: 3, user_id: 1, title: 'Add/Drop Deadline', message: 'Final add/drop deadline is March 12, 2026.', is_read: false, created_at: '2026-03-05 08:00' }
];

const admin_action_logs = [
  { action_id: 1, admin_user_id: 3, action_type: 'create_section', action_at: '2026-03-04 13:10' }
];

export const student_profile = {
  full_name: 'Mahmudul Hasan',
  email: 'student@scrs.com',
  student_id_no: '2021-1-60-123',
  department_name: 'Computer Science and Engineering',
  semester: 'Spring 2026',
  advisor_name: 'Dr. Farhana Rahman',
  completed_credits: 81,
  cgpa: 3.61,
  max_credit_limit: 15
};

export const available_courses = course_sections.map((item) => ({ ...item, available_seat: item.seat_limit - item.seat_taken }));

export const registration_requests_data = registration_requests.map((req) => {
  const detail = registration_request_details.find((it) => it.request_id === req.request_id);
  return {
    request_id: req.request_id,
    request_type: req.request_type,
    request_status: req.request_status,
    advisor_comment: req.advisor_comment || 'Pending advisor review',
    requested_at: req.requested_at,
    course_code: detail.course_code,
    course_title: detail.course_title,
    section_name: detail.section_name
  };
});

export const registered_courses = enrollments;
export const student_notifications = notifications;

export const student_schema_seed = {
  users,
  departments,
  advisors,
  students,
  semesters,
  courses,
  course_prerequisites: [{ course_code: 'CSE311', prerequisite_course_code: 'CSE221' }],
  course_sections,
  student_completed_courses,
  registration_requests,
  registration_request_details,
  enrollments,
  notifications,
  admin_action_logs
};
