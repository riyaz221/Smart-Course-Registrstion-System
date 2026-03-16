<template>
  <section class="stack">
    <h2 class="page-title">Reports</h2>
    <div style="display:flex; gap:10px;"><AppButton variant="secondary">Export</AppButton></div>
    <AppCard title="Course Wise Student List"><AppTable :columns="courseColumns" :rows="reports.report_course_wise" /></AppCard>
    <AppCard title="Student Registration Summary"><AppTable :columns="studentColumns" :rows="reports.report_student_summary" /></AppCard>
    <AppCard title="Semester Wise Report"><AppTable :columns="semesterColumns" :rows="reports.report_semester_wise" /></AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppButton from '../../components/common/AppButton.vue';
import { adminService } from '../../services/adminService';

export default {
  name: 'AdminReportsView',
  components: { AppCard, AppTable, AppButton },
  data() { return { reports: { report_course_wise: [], report_student_summary: [], report_semester_wise: [] } }; },
  computed: {
    courseColumns() { return [{ key: 'course_code', label: 'Course Code' }, { key: 'course_title', label: 'Course Title' }, { key: 'total_students', label: 'Total Students' }]; },
    studentColumns() { return [{ key: 'student_id_no', label: 'Student ID' }, { key: 'full_name', label: 'Student Name' }, { key: 'total_registered_courses', label: 'Total Registered Courses' }, { key: 'total_credits', label: 'Total Credits' }]; },
    semesterColumns() { return [{ key: 'semester_name', label: 'Semester Name' }, { key: 'year', label: 'Year' }, { key: 'total_requests', label: 'Total Requests' }, { key: 'approved_requests', label: 'Approved' }, { key: 'rejected_requests', label: 'Rejected' }, { key: 'pending_requests', label: 'Pending' }]; }
  },
  async mounted() { this.reports = await adminService.getReports(); }
};
</script>
