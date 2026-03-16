import { api } from './api';

export async function getAdminDashboardSummary() {
  return api.get('/admin/dashboard');
}

export const adminService = {
  async getProfile() {
    return api.get('/admin/profile');
  },
  async getStudents() {
    return api.get('/admin/students');
  },
  async createStudent(payload) {
    return api.post('/admin/students', payload);
  },
  async updateStudent(payload) {
    return api.put('/admin/students', payload);
  },
  async deleteStudent(studentId) {
    return api.delete(`/admin/students?student_id=${studentId}`);
  },
  async getAdvisors() {
    return api.get('/admin/advisors');
  },
  async createAdvisor(payload) {
    return api.post('/admin/advisors', payload);
  },
  async updateAdvisor(payload) {
    return api.put('/admin/advisors', payload);
  },
  async deleteAdvisor(advisorId) {
    return api.delete(`/admin/advisors?advisor_id=${advisorId}`);
  },
  async getCourses() {
    return api.get('/admin/courses');
  },
  async createCourse(payload) {
    return api.post('/admin/courses', payload);
  },
  async updateCourse(payload) {
    return api.put('/admin/courses', payload);
  },
  async deleteCourse(courseId) {
    return api.delete(`/admin/courses?course_id=${courseId}`);
  },
  async getSections() {
    return api.get('/admin/sections');
  },
  async createSection(payload) {
    return api.post('/admin/sections', payload);
  },
  async updateSection(payload) {
    return api.put('/admin/sections', payload);
  },
  async deleteSection(sectionId) {
    return api.delete(`/admin/sections?section_id=${sectionId}`);
  },
  async getDepartments() {
    return api.get('/admin/departments');
  },
  async createDepartment(payload) {
    return api.post('/admin/departments', payload);
  },
  async updateDepartment(payload) {
    return api.put('/admin/departments', payload);
  },
  async deleteDepartment(departmentId) {
    return api.delete(`/admin/departments?department_id=${departmentId}`);
  },
  async getSemesters() {
    return api.get('/admin/semesters');
  },
  async createSemester(payload) {
    return api.post('/admin/semesters', payload);
  },
  async updateSemester(payload) {
    return api.put('/admin/semesters', payload);
  },
  async deleteSemester(semesterId) {
    return api.delete(`/admin/semesters?semester_id=${semesterId}`);
  },
  async getSeatManagement() {
    return api.get('/admin/seat-management');
  },
  async getRecentRegistrations() {
    const dashboard = await getAdminDashboardSummary();
    return dashboard.recent_registrations || [];
  },
  async getRecentRegistrationRequests() {
    const dashboard = await getAdminDashboardSummary();
    return dashboard.recent_request_rows || [];
  },
  async getDashboardSummary() {
    return getAdminDashboardSummary();
  },
  async getNotifications() {
    return api.get('/admin/notifications');
  },
  async createNotification(payload) {
    return api.post('/admin/notifications', payload);
  },
  async getAdminActivityLogs() {
    const dashboard = await getAdminDashboardSummary();
    return dashboard.activity_logs || [];
  },
  async getReports() {
    const [report_course_wise, report_student_summary, report_semester_wise] = await Promise.all([
      api.get('/admin/reports/course-wise-student-list'),
      api.get('/admin/reports/student-registration-summary'),
      api.get('/admin/reports/semester-wise')
    ]);

    return { report_course_wise, report_student_summary, report_semester_wise };
  }
};
