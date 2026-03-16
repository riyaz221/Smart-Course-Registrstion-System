<template>
  <div class="dashboard-layout">
    <AppSidebar :panel-title="panelTitle" :items="sidebarItems" @logout="onLogout" />
    <section class="dashboard-main">
      <AppNavbar :title="title" :role="role" :user-name="userName" />
      <main class="dashboard-content"><slot /></main>
    </section>
  </div>
</template>

<script>
import AppNavbar from './AppNavbar.vue';
import AppSidebar from './AppSidebar.vue';

export default {
  name: 'DashboardLayout',
  components: { AppNavbar, AppSidebar },
  props: {
    title: { type: String, default: '' },
    role: { type: String, default: '' },
    userName: { type: String, default: '' },
    panelTitle: { type: String, default: '' },
    sidebarItems: { type: Array, default: () => [] }
  },
  methods: {
    onLogout() {
      localStorage.removeItem('scrs_role');
      localStorage.removeItem('scrs_user_name');
      localStorage.removeItem('scrs_student_id');
      this.$router.push('/login');
    }
  }
};
</script>

<style scoped>
.dashboard-layout { display: flex; min-height: 100vh; }
.dashboard-main { flex: 1; min-width: 0; }
.dashboard-content { padding: 18px; }
@media (max-width: 920px) { .dashboard-layout { flex-direction: column; } }
</style>
