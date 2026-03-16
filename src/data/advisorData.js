export const advisor_profile = {
  full_name: 'Dr. Farhana Rahman',
  email: 'advisor@scrs.com',
  department: 'Computer Science and Engineering',
  designation: 'Associate Professor'
};

export const assigned_students = [
  { student_name: 'Mahmudul Hasan', student_id_no: '2021-1-60-123', department_name: 'Computer Science and Engineering', semester: 'Spring 2026', cgpa: 3.61, action: 'View Profile' },
  { student_name: 'Tasnim Jahan', student_id_no: '2021-1-60-156', department_name: 'Computer Science and Engineering', semester: 'Spring 2026', cgpa: 3.44, action: 'View Profile' }
];

export const advisor_requests = [
  { request_id: 9001, student_name: 'Mahmudul Hasan', student_id_no: '2021-1-60-123', request_type: 'add', course_code: 'CSE311', course_title: 'Database Systems', section_name: 'A', requested_at: '2026-03-06 09:20', request_status: 'pending', advisor_comment: '' },
  { request_id: 9002, student_name: 'Tasnim Jahan', student_id_no: '2021-1-60-156', request_type: 'drop', course_code: 'CSE325', course_title: 'Artificial Intelligence', section_name: 'B', requested_at: '2026-03-05 12:15', request_status: 'approved', advisor_comment: 'Approved after verifying workload.' },
  { request_id: 9003, student_name: 'Sabbir Ahmed', student_id_no: '2021-1-60-166', request_type: 'add', course_code: 'CSE331', course_title: 'Computer Networks', section_name: 'C', requested_at: '2026-03-03 10:10', request_status: 'rejected', advisor_comment: 'Prerequisite incomplete.' }
];

export const feedback_history = advisor_requests.filter((item) => item.advisor_comment).map((item) => ({
  student_name: item.student_name,
  student_id_no: item.student_id_no,
  course_code: item.course_code,
  request_type: item.request_type,
  request_status: item.request_status,
  advisor_comment: item.advisor_comment,
  commented_at: item.requested_at
}));
