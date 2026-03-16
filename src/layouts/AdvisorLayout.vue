<template>
  <DashboardLayout title="Advisor Portal" role="advisor" :user-name="userName" panel-title="Advisor Menu" :sidebar-items="items">
    <router-view />
  </DashboardLayout>
</template>

<script>
import DashboardLayout from '../components/layout/DashboardLayout.vue';

export default {
  name: 'AdvisorLayout',
  components: { DashboardLayout },
  computed: {
    userName() {
      return localStorage.getItem('scrs_user_name') || 'Advisor User';
    },
    items() {
      return [
        { label: 'Dashboard', path: '/advisor/dashboard' },
        { label: 'Assigned Students', path: '/advisor/assigned-students' },
        { label: 'Pending Requests', path: '/advisor/pending-requests' },
        { label: 'Approved Requests', path: '/advisor/approved-requests' },
        { label: 'Rejected Requests', path: '/advisor/rejected-requests' },
        { label: 'Feedback', path: '/advisor/feedback' },
        { label: 'Profile', path: '/advisor/profile' }
      ];
    }
  }
};
</script>
