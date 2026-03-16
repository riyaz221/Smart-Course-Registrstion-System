<template>
  <section class="stack">
    <h2 class="page-title">Admin Dashboard</h2>
    <p v-if="loadingSummary" class="status-text">Loading dashboard summary...</p>
    <p v-else-if="summaryError" class="status-text error-text">{{ summaryError }}</p>
    <AdminStatsCards :stats="stats" @select="openStatDetails" />

    <AppCard title="Quick Actions">
      <div class="quick-actions">
        <AppButton @click="goTo('/admin/manage-courses')">Add New Course</AppButton>
        <AppButton @click="goTo('/admin/manage-sections')">Create New Section</AppButton>
        <AppButton @click="goTo('/admin/manage-students')">Add New Student</AppButton>
        <AppButton @click="goTo('/admin/manage-advisors')">Add New Advisor</AppButton>
        <AppButton @click="goTo('/admin/manage-semesters')">Create Semester</AppButton>
        <AppButton @click="goTo('/admin/notifications')">Send Notification</AppButton>
      </div>
    </AppCard>

    <AppCard title="Recent Registration Requests">
      <AppTable :columns="requestColumns" :rows="recentRequestRows">
        <template #cell-request_status="{ row }">
          <AppBadge :variant="statusVariant(row.request_status)">{{ row.request_status }}</AppBadge>
        </template>
      </AppTable>
    </AppCard>

    <div class="grid-2">
      <AppCard title="Most Popular Courses">
        <AppTable :columns="popularCourseColumns" :rows="popularCourses" />
      </AppCard>
      <AppCard title="Section Seat Status">
        <AppTable :columns="seatStatusColumns" :rows="seatStatusRows" />
      </AppCard>
    </div>

    <div class="grid-2">
      <AppCard title="Recent Notifications">
        <AppTable :columns="notificationColumns" :rows="recentNotifications" />
      </AppCard>
      <AppCard title="Registration Overview">
        <div class="chart-wrap">
          <div v-for="item in registrationChart" :key="item.label" class="bar-row">
            <div class="bar-label">{{ item.label }}</div>
            <div class="bar-track">
              <div class="bar-fill" :style="{ width: item.width, background: item.color }"></div>
            </div>
            <strong>{{ item.value }}</strong>
          </div>
        </div>
      </AppCard>
    </div>

    <div class="grid-2">
      <AppCard title="Recent Admin Activities">
        <AppTable :columns="activityColumns" :rows="activityLogs" />
      </AppCard>
      <AppCard title="Student Overview">
        <AppTable :columns="studentOverviewColumns" :rows="studentOverviewRows" />
      </AppCard>
    </div>

    <AppCard title="Semester Timeline">
      <AppTable :columns="semesterTimelineColumns" :rows="semesterTimelineRows" />
    </AppCard>
  </section>
</template>

<script>
import AdminStatsCards from '../../components/admin/AdminStatsCards.vue';
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppButton from '../../components/common/AppButton.vue';
import AppBadge from '../../components/common/AppBadge.vue';
import { adminService, getAdminDashboardSummary } from '../../services/adminService';

export default {
  name: 'AdminDashboardView',
  components: { AdminStatsCards, AppCard, AppTable, AppButton, AppBadge },
  data() {
    return {
      students: [],
      advisors: [],
      courses: [],
      sections: [],
      loadingSummary: false,
      summaryError: '',
      dashboardSummary: {
        total_students: 0,
        total_advisors: 0,
        total_courses: 0,
        total_sections: 0,
        total_requests: 0,
        recent_registrations: [],
        course_statistics: [],
        pending_request_overview: { pending_requests: 0, approved_requests: 0, rejected_requests: 0 }
      },
      recentRequestRows: [],
      notifications: [],
      activityLogs: [],
      reports: { report_course_wise: [] },
      semesters: []
    };
  },
  computed: {
    activeSemester() {
      return this.semesters.find((item) => item.status === 'active');
    },
    stats() {
      return [
        { label: 'Total Students', value: this.dashboardSummary.total_students, route: '/admin/manage-students' },
        { label: 'Total Advisors', value: this.dashboardSummary.total_advisors, route: '/admin/manage-advisors' },
        { label: 'Total Courses', value: this.dashboardSummary.total_courses, route: '/admin/manage-courses' },
        { label: 'Total Sections', value: this.dashboardSummary.total_sections, route: '/admin/manage-sections' },
        { label: 'Total Requests', value: this.dashboardSummary.total_requests, route: '/admin/reports' },
        { label: 'Active Semester', value: this.activeSemester ? `${this.activeSemester.semester_name} ${this.activeSemester.year}` : 'N/A', route: '/admin/manage-semesters' },
        { label: 'Total Enrollments', value: this.dashboardSummary.recent_registrations.length, route: '/admin/reports' },
        { label: 'Pending Requests', value: this.dashboardSummary.pending_request_overview.pending_requests, route: '/admin/reports' },
        { label: 'Available Seats', value: this.seatStatusRows.reduce((sum, item) => sum + Number(item.available_seat || 0), 0), route: '/admin/seat-management' }
      ];
    },
    popularCourses() {
      return this.dashboardSummary.course_statistics?.length ? this.dashboardSummary.course_statistics : (this.reports.report_course_wise || []);
    },
    seatStatusRows() {
      return this.sections.map((item) => ({
        course_code: item.course_code,
        section_name: item.section_name,
        seat_limit: item.seat_limit,
        seat_taken: item.seat_taken,
        available_seat: Number(item.seat_limit) - Number(item.seat_taken)
      }));
    },
    recentNotifications() {
      return this.notifications.slice(0, 5);
    },
    registrationChart() {
      const pending = this.dashboardSummary.pending_request_overview.pending_requests || 0;
      const approved = this.dashboardSummary.pending_request_overview.approved_requests || 0;
      const rejected = this.dashboardSummary.pending_request_overview.rejected_requests || 0;
      const max = Math.max(pending, approved, rejected, 1);
      return [
        { label: 'Pending Requests', value: pending, width: `${(pending / max) * 100}%`, color: '#f2a51a' },
        { label: 'Approved Requests', value: approved, width: `${(approved / max) * 100}%`, color: '#1f8a55' },
        { label: 'Rejected Requests', value: rejected, width: `${(rejected / max) * 100}%`, color: '#b53636' }
      ];
    },
    averageCgpa() {
      if (!this.students.length) return '0.00';
      const total = this.students.reduce((sum, item) => sum + Number(item.cgpa || 0), 0);
      return (total / this.students.length).toFixed(2);
    },
    studentsPerDepartment() {
      const grouped = this.students.reduce((acc, item) => {
        const key = item.department_name;
        acc[key] = (acc[key] || 0) + 1;
        return acc;
      }, {});
      return Object.keys(grouped)
        .map((department_name) => `${department_name}: ${grouped[department_name]}`)
        .join(', ');
    },
    studentOverviewRows() {
      return [
        { metric: 'Total Students', value: this.students.length },
        { metric: 'Average CGPA', value: this.averageCgpa },
        { metric: 'Students per Department', value: this.studentsPerDepartment || 'N/A' }
      ];
    },
    semesterTimelineRows() {
      if (!this.activeSemester) return [];
      return [{
        semester_name: `${this.activeSemester.semester_name} ${this.activeSemester.year}`,
        semester_start: this.activeSemester.start_date,
        add_drop_deadline: this.activeSemester.add_drop_deadline,
        semester_end: this.activeSemester.end_date
      }];
    },
    requestColumns() {
      return [
        { key: 'student_name', label: 'Student Name' },
        { key: 'student_id_no', label: 'Student ID' },
        { key: 'course_code', label: 'Course Code' },
        { key: 'course_title', label: 'Course Title' },
        { key: 'section_name', label: 'Section' },
        { key: 'request_type', label: 'Request Type' },
        { key: 'request_status', label: 'Status' },
        { key: 'requested_at', label: 'Date' }
      ];
    },
    popularCourseColumns() {
      return [
        { key: 'course_code', label: 'Course' },
        { key: 'total_students', label: 'Enrolled' }
      ];
    },
    seatStatusColumns() {
      return [
        { key: 'course_code', label: 'Course' },
        { key: 'section_name', label: 'Section' },
        { key: 'seat_limit', label: 'Seat Limit' },
        { key: 'seat_taken', label: 'Taken' },
        { key: 'available_seat', label: 'Available' }
      ];
    },
    notificationColumns() {
      return [
        { key: 'title', label: 'Title' },
        { key: 'message', label: 'Message' },
        { key: 'created_at', label: 'Date' }
      ];
    },
    activityColumns() {
      return [
        { key: 'admin_name', label: 'Admin' },
        { key: 'action', label: 'Action' },
        { key: 'action_time', label: 'Time' }
      ];
    },
    studentOverviewColumns() {
      return [
        { key: 'metric', label: 'Metric' },
        { key: 'value', label: 'Value' }
      ];
    },
    semesterTimelineColumns() {
      return [
        { key: 'semester_name', label: 'Semester' },
        { key: 'semester_start', label: 'Semester Start' },
        { key: 'add_drop_deadline', label: 'Add/Drop Deadline' },
        { key: 'semester_end', label: 'Semester End' }
      ];
    }
  },
  async mounted() {
    this.loadingSummary = true;
    this.summaryError = '';
    try {
      this.dashboardSummary = await getAdminDashboardSummary();
    } catch (error) {
      this.summaryError = 'Failed to load dashboard summary.';
    } finally {
      this.loadingSummary = false;
    }

    this.students = await adminService.getStudents();
    this.advisors = await adminService.getAdvisors();
    this.courses = await adminService.getCourses();
    this.sections = await adminService.getSections();
    this.recentRequestRows = await adminService.getRecentRegistrationRequests();
    this.notifications = await adminService.getNotifications();
    this.activityLogs = await adminService.getAdminActivityLogs();
    this.reports = await adminService.getReports();
    this.semesters = await adminService.getSemesters();
  },
  methods: {
    statusVariant(status) {
      if (status === 'approved') return 'success';
      if (status === 'rejected') return 'danger';
      return 'warning';
    },
    openStatDetails(item) {
      if (!item?.route) {
        return;
      }
      this.$router.push(item.route);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    },
    goTo(path) {
      this.$router.push(path);
    }
  }
};
</script>

<style scoped>
.quick-actions {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.status-text {
  margin: -2px 0 0;
  font-size: 13px;
  color: var(--muted);
}

.error-text {
  color: var(--danger);
}

.chart-wrap {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.bar-row {
  display: grid;
  grid-template-columns: 140px 1fr auto;
  align-items: center;
  gap: 10px;
}

.bar-label {
  font-size: 13px;
  color: var(--muted);
}

.bar-track {
  height: 12px;
  border-radius: 999px;
  background: #e8eef9;
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  border-radius: inherit;
}

@media (max-width: 980px) {
  .quick-actions {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .quick-actions {
    grid-template-columns: 1fr;
  }
  .bar-row {
    grid-template-columns: 1fr;
  }
}
</style>
