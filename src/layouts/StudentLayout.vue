<template>
  <DashboardLayout title="Student Portal" role="student" :user-name="userName" panel-title="Student Menu" :sidebar-items="items">
    <router-view />
  </DashboardLayout>
</template>

<script>
import DashboardLayout from '../components/layout/DashboardLayout.vue';

export default {
  name: 'StudentLayout',
  components: { DashboardLayout },
  computed: {
    userName() {
      return localStorage.getItem('scrs_user_name') || 'Student User';
    },
    items() {
      return [
        { label: 'Dashboard', path: '/student/dashboard' },
        { label: 'My Profile', path: '/student/profile' },
        { label: 'Available Courses', path: '/student/available-courses' },
        { label: 'Add Course', path: '/student/add-course' },
        { label: 'Drop Course', path: '/student/drop-course' },
        { label: 'My Registered Courses', path: '/student/registered-courses' },
        { label: 'Class Schedule', path: '/student/class-schedule' },
        { label: 'Registration Requests', path: '/student/registration-requests' },
        { label: 'Notifications', path: '/student/notifications' }
      ];
    }
  }
};
</script>
