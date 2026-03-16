import { api } from './api';

export const advisorService = {
  async getDashboard() {
    return api.get('/advisor/dashboard');
  },
  async getProfile() {
    return api.get('/advisor/profile');
  },
  async getAssignedStudents() {
    return api.get('/advisor/assigned-students');
  },
  async getPendingRequests() {
    return api.get('/advisor/pending-requests');
  },
  async getApprovedRequests() {
    return api.get('/advisor/approved-requests');
  },
  async getRejectedRequests() {
    return api.get('/advisor/rejected-requests');
  },
  async approveRequest(requestId) {
    return api.post('/advisor/requests/approve', { request_id: requestId });
  },
  async rejectRequest(requestId, comment) {
    return api.post('/advisor/requests/reject', { request_id: requestId, comment });
  },
  async getRequests() {
    const [pending, approved, rejected] = await Promise.all([
      api.get('/advisor/pending-requests'),
      api.get('/advisor/approved-requests'),
      api.get('/advisor/rejected-requests')
    ]);

    return [...pending, ...approved, ...rejected].sort(
      (left, right) => new Date(right.requested_at) - new Date(left.requested_at)
    );
  },
  async getFeedbackHistory() {
    const requests = await this.getRequests();
    return requests
      .filter((item) => item.advisor_comment)
      .map((item) => ({
        student_name: item.student_name,
        student_id_no: item.student_id_no,
        course_code: item.course_code,
        request_type: item.request_type,
        request_status: item.request_status,
        advisor_comment: item.advisor_comment,
        commented_at: item.reviewed_at || item.requested_at
      }));
  }
};
