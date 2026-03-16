<template>
  <section class="stack">
    <h2 class="page-title">Class Schedule</h2>
    <AppCard title="Weekly Class Schedule">
      <AppTable :columns="columns" :rows="schedule" />
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import { studentService } from '../../services/studentService';

export default {
  name: 'StudentClassScheduleView',
  components: { AppCard, AppTable },
  data() { return { schedule: [] }; },
  computed: {
    columns() { return [{ key: 'day_of_week', label: 'Day' }, { key: 'course_code', label: 'Course' }, { key: 'section_name', label: 'Section' }, { key: 'start_time', label: 'Start' }, { key: 'end_time', label: 'End' }, { key: 'room_no', label: 'Room' }]; }
  },
  async mounted() { this.schedule = await studentService.getRegisteredCourses(); }
};
</script>
