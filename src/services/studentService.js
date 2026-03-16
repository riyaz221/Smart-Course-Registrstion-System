import { api } from './api';

export async function getStudentDashboardData() {
  return api.get('/student/dashboard');
}

export const studentService = {
  async getProfile() {
    return api.get('/student/profile');
  },
  async getAvailableCourses() {
    return api.get('/student/available-courses');
  },
  async addRequest(payload) {
    return api.post('/student/add-request', payload);
  },
  async dropRequest(payload) {
    return api.post('/student/drop-request', payload);
  },
  async getRegistrationRequests() {
    return api.get('/student/requests');
  },
  async getCompletedCourses() {
    return api.get('/student/completed-courses');
  },
  async getCurrentRegisteredCourses() {
    return api.get('/student/current-registered-courses');
  },
  async getRegisteredCourses() {
    return api.get('/student/registered-courses');
  },
  async getClassSchedule() {
    return api.get('/student/class-schedule');
  },
  async getNotifications() {
    return api.get('/student/notifications');
  },
  async markNotificationsRead(notificationIds = []) {
    return api.patch('/student/notifications/read', { notification_ids: notificationIds });
  },
  async clearNotifications(notificationIds = []) {
    return api.delete('/student/notifications', { notification_ids: notificationIds });
  },
  async getDashboardData() {
    return getStudentDashboardData();
  }
};
