<template>
  <section class="stack">
    <h2 class="page-title">Feedback</h2>
    <AppCard><AppTable :columns="columns" :rows="feedback" /></AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import { advisorService } from '../../services/advisorService';

export default {
  name: 'AdvisorFeedbackView',
  components: { AppCard, AppTable },
  data() { return { feedback: [] }; },
  computed: { columns() { return [{ key: 'student_name', label: 'Student Name' }, { key: 'student_id_no', label: 'Student ID' }, { key: 'course_code', label: 'Course Code' }, { key: 'request_type', label: 'Request Type' }, { key: 'request_status', label: 'Status' }, { key: 'advisor_comment', label: 'Advisor Comment' }, { key: 'commented_at', label: 'Commented At' }]; } },
  async mounted() { this.feedback = await advisorService.getFeedbackHistory(); }
};
</script>
