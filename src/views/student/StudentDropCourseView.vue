<template>
  <section class="stack">
    <h2 class="page-title">Drop Course</h2>
    <div class="note warning-note">Add/Drop deadline: March 12, 2026</div>
    <div v-if="message" class="note">{{ message }}</div>
    <div v-if="error" class="note danger-note">{{ error }}</div>
    <AppCard title="Currently Enrolled Courses">
      <AppTable :columns="columns" :rows="courses">
        <template #cell-action="{ row }">
          <AppButton variant="danger" @click="dropCourse(row)">Drop</AppButton>
        </template>
      </AppTable>
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppButton from '../../components/common/AppButton.vue';
import { studentService } from '../../services/studentService';

export default {
  name: 'StudentDropCourseView',
  components: { AppCard, AppTable, AppButton },
  data() { return { courses: [], message: '', error: '' }; },
  computed: {
    columns() { return [{ key: 'course_code', label: 'Course Code' }, { key: 'course_title', label: 'Course Title' }, { key: 'section_name', label: 'Section' }, { key: 'enrollment_status', label: 'Enrollment Status' }, { key: 'action', label: 'Action' }]; }
  },
  async mounted() { await this.loadCourses(); },
  methods: {
    async loadCourses() {
      this.courses = await studentService.getRegisteredCourses();
    },
    async dropCourse(row) {
      this.message = '';
      this.error = '';
      try {
        await studentService.dropRequest({ section_id: row.section_id || row._section_id });
        this.message = `${row.course_code} section ${row.section_name} drop request sent to advisor.`;
        await this.loadCourses();
      } catch (error) {
        this.error = error.message || 'Drop request failed.';
      }
    }
  }
};
</script>
