import { createRouter, createWebHistory } from 'vue-router';
import LoginView from '../views/auth/LoginView.vue';
import StudentLayout from '../layouts/StudentLayout.vue';
import AdvisorLayout from '../layouts/AdvisorLayout.vue';
import AdminLayout from '../layouts/AdminLayout.vue';

import StudentDashboardView from '../views/student/StudentDashboardView.vue';
import StudentProfileView from '../views/student/StudentProfileView.vue';
import StudentAvailableCoursesView from '../views/student/StudentAvailableCoursesView.vue';
import StudentAddCourseView from '../views/student/StudentAddCourseView.vue';
import StudentDropCourseView from '../views/student/StudentDropCourseView.vue';
import StudentRegisteredCoursesView from '../views/student/StudentRegisteredCoursesView.vue';
import StudentClassScheduleView from '../views/student/StudentClassScheduleView.vue';
import StudentRegistrationRequestsView from '../views/student/StudentRegistrationRequestsView.vue';
import StudentNotificationsView from '../views/student/StudentNotificationsView.vue';

import AdvisorDashboardView from '../views/advisor/AdvisorDashboardView.vue';
import AdvisorAssignedStudentsView from '../views/advisor/AdvisorAssignedStudentsView.vue';
import AdvisorPendingRequestsView from '../views/advisor/AdvisorPendingRequestsView.vue';
import AdvisorApprovedRequestsView from '../views/advisor/AdvisorApprovedRequestsView.vue';
import AdvisorRejectedRequestsView from '../views/advisor/AdvisorRejectedRequestsView.vue';
import AdvisorFeedbackView from '../views/advisor/AdvisorFeedbackView.vue';
import AdvisorProfileView from '../views/advisor/AdvisorProfileView.vue';

import AdminDashboardView from '../views/admin/AdminDashboardView.vue';
import AdminManageStudentsView from '../views/admin/AdminManageStudentsView.vue';
import AdminManageAdvisorsView from '../views/admin/AdminManageAdvisorsView.vue';
import AdminManageCoursesView from '../views/admin/AdminManageCoursesView.vue';
import AdminManageSectionsView from '../views/admin/AdminManageSectionsView.vue';
import AdminManageDepartmentsView from '../views/admin/AdminManageDepartmentsView.vue';
import AdminManageSemestersView from '../views/admin/AdminManageSemestersView.vue';
import AdminSeatManagementView from '../views/admin/AdminSeatManagementView.vue';
import AdminReportsView from '../views/admin/AdminReportsView.vue';
import AdminNotificationsView from '../views/admin/AdminNotificationsView.vue';
import AdminProfileView from '../views/admin/AdminProfileView.vue';

const routes = [
  { path: '/', redirect: '/login' },
  { path: '/login', component: LoginView },
  {
    path: '/student',
    component: StudentLayout,
    meta: { role: 'student' },
    children: [
      { path: 'dashboard', component: StudentDashboardView },
      { path: 'profile', component: StudentProfileView },
      { path: 'available-courses', component: StudentAvailableCoursesView },
      { path: 'add-course', component: StudentAddCourseView },
      { path: 'drop-course', component: StudentDropCourseView },
      { path: 'registered-courses', component: StudentRegisteredCoursesView },
      { path: 'class-schedule', component: StudentClassScheduleView },
      { path: 'registration-requests', component: StudentRegistrationRequestsView },
      { path: 'notifications', component: StudentNotificationsView }
    ]
  },
  {
    path: '/advisor',
    component: AdvisorLayout,
    meta: { role: 'advisor' },
    children: [
      { path: 'dashboard', component: AdvisorDashboardView },
      { path: 'assigned-students', component: AdvisorAssignedStudentsView },
      { path: 'pending-requests', component: AdvisorPendingRequestsView },
      { path: 'approved-requests', component: AdvisorApprovedRequestsView },
      { path: 'rejected-requests', component: AdvisorRejectedRequestsView },
      { path: 'feedback', component: AdvisorFeedbackView },
      { path: 'profile', component: AdvisorProfileView }
    ]
  },
  {
    path: '/admin',
    component: AdminLayout,
    meta: { role: 'admin' },
    children: [
      { path: 'dashboard', component: AdminDashboardView },
      { path: 'manage-students', component: AdminManageStudentsView },
      { path: 'manage-advisors', component: AdminManageAdvisorsView },
      { path: 'manage-courses', component: AdminManageCoursesView },
      { path: 'manage-sections', component: AdminManageSectionsView },
      { path: 'manage-departments', component: AdminManageDepartmentsView },
      { path: 'manage-semesters', component: AdminManageSemestersView },
      { path: 'seat-management', component: AdminSeatManagementView },
      { path: 'reports', component: AdminReportsView },
      { path: 'notifications', component: AdminNotificationsView },
      { path: 'profile', component: AdminProfileView }
    ]
  }
];

const router = createRouter({
  history: createWebHistory(),
  routes
});

router.beforeEach((to, from, next) => {
  const role = localStorage.getItem('scrs_role');
  if (to.path === '/login') {
    next();
    return;
  }
  if (!role) {
    next('/login');
    return;
  }
  if (to.meta.role && to.meta.role !== role) {
    next(`/${role}/dashboard`);
    return;
  }
  next();
});

export default router;
