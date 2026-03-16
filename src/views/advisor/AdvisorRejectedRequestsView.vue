<template>
  <section class="stack">
    <h2 class="page-title">Rejected Requests</h2>
    <AppCard><AppTable :columns="columns" :rows="rejected" /></AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import { advisorService } from '../../services/advisorService';

export default {
  name: 'AdvisorRejectedRequestsView',
  components: { AppCard, AppTable },
  data() { return { rejected: [] }; },
  computed: { columns() { return [{ key: 'student_name', label: 'Student Name' }, { key: 'student_id_no', label: 'Student ID' }, { key: 'request_type', label: 'Request Type' }, { key: 'course_code', label: 'Course Code' }, { key: 'course_title', label: 'Course Title' }, { key: 'section_name', label: 'Section' }, { key: 'requested_at', label: 'Requested At' }, { key: 'advisor_comment', label: 'Advisor Comment' }]; } },
  async mounted() { const requests = await advisorService.getRequests(); this.rejected = requests.filter((item) => item.request_status === 'rejected'); }
};
</script>
