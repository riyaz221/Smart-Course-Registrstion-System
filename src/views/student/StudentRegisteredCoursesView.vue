<template>
  <section class="stack">
    <h2 class="page-title">My Registered Courses</h2>
    <AppCard title="Approved Enrollments">
      <AppTable :columns="columns" :rows="courses" />
      <p><strong>Total Registered Courses:</strong> {{ courses.length }}</p>
      <p><strong>Total Credits:</strong> {{ totalCredits }}</p>
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import { studentService } from '../../services/studentService';

export default {
  name: 'StudentRegisteredCoursesView',
  components: { AppCard, AppTable },
  data() { return { courses: [], refreshTimer: null }; },
  computed: {
    columns() { return [{ key: 'course_code', label: 'Course Code' }, { key: 'course_title', label: 'Course Title' }, { key: 'credit', label: 'Credit' }, { key: 'section_name', label: 'Section' }, { key: 'instructor_name', label: 'Instructor' }, { key: 'day_of_week', label: 'Day' }, { key: 'start_time', label: 'Start' }, { key: 'end_time', label: 'End' }, { key: 'room_no', label: 'Room' }, { key: 'enrollment_status', label: 'Enrollment Status' }]; },
    totalCredits() { return this.courses.reduce((sum, item) => sum + Number(item.credit || 0), 0); }
  },
  async mounted() {
    await this.loadCourses();
    this.refreshTimer = window.setInterval(this.loadCourses, 10000);
    window.addEventListener('focus', this.loadCourses);
  },
  beforeUnmount() {
    if (this.refreshTimer) {
      window.clearInterval(this.refreshTimer);
    }
    window.removeEventListener('focus', this.loadCourses);
  },
  methods: {
    async loadCourses() {
      this.courses = await studentService.getCurrentRegisteredCourses();
    }
  }
};
</script>
