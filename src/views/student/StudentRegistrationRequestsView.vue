<template>
  <section class="stack">
    <h2 class="page-title">Registration Requests</h2>
    <AppCard title="Request History">
      <AppTable :columns="columns" :rows="requests">
        <template #cell-course="{ row }">{{ row.course_code }} - {{ row.course_title }}</template>
        <template #cell-request_status="{ row }">
          <AppBadge :variant="statusVariant(row.request_status)">{{ row.request_status }}</AppBadge>
        </template>
      </AppTable>
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppBadge from '../../components/common/AppBadge.vue';
import { studentService } from '../../services/studentService';

export default {
  name: 'StudentRegistrationRequestsView',
  components: { AppCard, AppTable, AppBadge },
  data() { return { requests: [] }; },
  computed: {
    columns() { return [{ key: 'request_type', label: 'Request Type' }, { key: 'course', label: 'Course' }, { key: 'section_name', label: 'Section' }, { key: 'requested_at', label: 'Request Date' }, { key: 'request_status', label: 'Status' }, { key: 'advisor_comment', label: 'Advisor Comment' }]; }
  },
  async mounted() { this.requests = await studentService.getRegistrationRequests(); },
  methods: { statusVariant(status) { return status === 'approved' ? 'success' : status === 'rejected' ? 'danger' : 'warning'; } }
};
</script>
