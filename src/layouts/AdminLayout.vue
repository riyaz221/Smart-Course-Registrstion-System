<template>
  <DashboardLayout title="Admin Portal" role="admin" :user-name="userName" panel-title="Admin Menu" :sidebar-items="items">
    <router-view />
  </DashboardLayout>
</template>

<script>
import DashboardLayout from '../components/layout/DashboardLayout.vue';

export default {
  name: 'AdminLayout',
  components: { DashboardLayout },
  computed: {
    userName() {
      return localStorage.getItem('scrs_user_name') || 'Saiful Islam Riyaz';
    },
    items() {
      return [
        { label: 'Dashboard', path: '/admin/dashboard' },
        { label: 'Manage Students', path: '/admin/manage-students' },
        { label: 'Manage Advisors', path: '/admin/manage-advisors' },
        { label: 'Manage Courses', path: '/admin/manage-courses' },
        { label: 'Manage Sections', path: '/admin/manage-sections' },
        { label: 'Manage Departments', path: '/admin/manage-departments' },
        { label: 'Manage Semesters', path: '/admin/manage-semesters' },
        { label: 'Seat Management', path: '/admin/seat-management' },
        { label: 'Reports', path: '/admin/reports' },
        { label: 'Notifications', path: '/admin/notifications' },
        { label: 'Profile', path: '/admin/profile' }
      ];
    }
  }
};
</script>
