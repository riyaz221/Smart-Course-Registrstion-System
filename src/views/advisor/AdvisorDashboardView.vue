<template>
  <section class="stack">
    <h2 class="page-title">Advisor Dashboard</h2>
    <AdvisorStatsCards :stats="stats" @select="openStatDetails" />
    <div class="grid-2">
      <AppCard title="Latest Pending Requests"><AppTable :columns="requestColumns" :rows="pending" /></AppCard>
      <AppCard title="Recent Feedback"><AppTable :columns="feedbackColumns" :rows="feedback" /></AppCard>
    </div>
  </section>
</template>

<script>
import AdvisorStatsCards from '../../components/advisor/AdvisorStatsCards.vue';
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import { advisorService } from '../../services/advisorService';

export default {
  name: 'AdvisorDashboardView',
  components: { AdvisorStatsCards, AppCard, AppTable },
  data() { return { students: [], requests: [], feedback: [], refreshTimer: null }; },
  computed: {
    stats() {
      return [
        { label: 'Total Assigned Students', value: this.students.length, route: '/advisor/assigned-students' },
        { label: 'Pending Requests', value: this.requests.filter((i) => i.request_status === 'pending').length, route: '/advisor/pending-requests' },
        { label: 'Approved Requests', value: this.requests.filter((i) => i.request_status === 'approved').length, route: '/advisor/approved-requests' },
        { label: 'Rejected Requests', value: this.requests.filter((i) => i.request_status === 'rejected').length, route: '/advisor/rejected-requests' }
      ];
    },
    pending() { return this.requests.filter((item) => item.request_status === 'pending'); },
    requestColumns() { return [{ key: 'student_name', label: 'Student' }, { key: 'course_code', label: 'Course Code' }, { key: 'request_type', label: 'Type' }, { key: 'requested_at', label: 'Requested At' }]; },
    feedbackColumns() { return [{ key: 'student_name', label: 'Student' }, { key: 'course_code', label: 'Course' }, { key: 'advisor_comment', label: 'Advisor Comment' }]; }
  },
  async mounted() {
    await this.loadDashboard();
    this.refreshTimer = window.setInterval(this.loadDashboard, 10000);
    window.addEventListener('focus', this.loadDashboard);
  },
  beforeUnmount() {
    if (this.refreshTimer) {
      window.clearInterval(this.refreshTimer);
    }
    window.removeEventListener('focus', this.loadDashboard);
  },
  methods: {
    async loadDashboard() {
      this.students = await advisorService.getAssignedStudents();
      this.requests = await advisorService.getRequests();
      this.feedback = await advisorService.getFeedbackHistory();
    },
    openStatDetails(item) {
      if (!item?.route) {
        return;
      }
      this.$router.push(item.route);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }
};
</script>
