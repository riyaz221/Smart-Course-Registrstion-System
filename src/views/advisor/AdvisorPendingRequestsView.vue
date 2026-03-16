<template>
  <section class="stack">
    <h2 class="page-title">Pending Requests</h2>
    <p v-if="message" class="state-text">{{ message }}</p>
    <p v-if="error" class="state-text error-text">{{ error }}</p>
    <AppCard>
      <AppTable :columns="columns" :rows="pending">
        <template #cell-comment_box="{ row }"><AppInput v-model="comments[row.request_id]" placeholder="Advisor comment" /></template>
        <template #cell-approve="{ row }"><AppButton variant="success" @click="approve(row)">Approve</AppButton></template>
        <template #cell-reject="{ row }"><AppButton variant="danger" @click="reject(row)">Reject</AppButton></template>
      </AppTable>
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppInput from '../../components/common/AppInput.vue';
import AppButton from '../../components/common/AppButton.vue';
import { advisorService } from '../../services/advisorService';

export default {
  name: 'AdvisorPendingRequestsView',
  components: { AppCard, AppTable, AppInput, AppButton },
  data() { return { pending: [], comments: {}, message: '', error: '' }; },
  computed: {
    columns() {
      return [
        { key: 'student_name', label: 'Student Name' }, { key: 'student_id_no', label: 'Student ID' },
        { key: 'request_type', label: 'Request Type' }, { key: 'course_code', label: 'Course Code' },
        { key: 'course_title', label: 'Course Title' }, { key: 'section_name', label: 'Section' },
        { key: 'requested_at', label: 'Requested At' }, { key: 'comment_box', label: 'Comment Box' },
        { key: 'approve', label: 'Approve' }, { key: 'reject', label: 'Reject' }
      ];
    }
  },
  async mounted() {
    await this.loadPending();
  },
  methods: {
    async loadPending() {
      const requests = await advisorService.getRequests();
      this.pending = requests.filter((item) => item.request_status === 'pending');
    },
    async approve(row) {
      this.message = '';
      this.error = '';
      try {
        await advisorService.approveRequest(row.request_id);
        this.message = `${row.course_code} request approved. Student dashboard will reflect it now.`;
        await this.loadPending();
      } catch (error) {
        this.error = error.message || 'Approval failed.';
      }
    },
    async reject(row) {
      this.message = '';
      this.error = '';
      try {
        await advisorService.rejectRequest(row.request_id, this.comments[row.request_id] || 'Rejected by advisor.');
        this.message = `${row.course_code} request rejected.`;
        await this.loadPending();
      } catch (error) {
        this.error = error.message || 'Rejection failed.';
      }
    }
  }
};
</script>

<style scoped>
.state-text {
  margin: 0;
  font-size: 13px;
  color: var(--muted);
}

.error-text {
  color: var(--danger);
}
</style>
