<template>
  <section class="stack">
    <div class="page-header">
      <h2 class="page-title">Student Dashboard</h2>
      <p class="page-subtitle">Academic level, running term, completed courses and current eligibility overview.</p>
      <p class="current-datetime">Current Date & Time: {{ currentDateTime }}</p>
    </div>

    <div class="term-grid">
      <AppCard title="Current Academic Semester">
        <p class="term-value">{{ dashboard.current_student_academic_level || '1.1' }}</p>
      </AppCard>
      <AppCard title="Running Registration Term">
        <p class="term-value">{{ dashboard.current_running_semester || 'Not configured' }}</p>
      </AppCard>
    </div>

    <StudentStatsCards :stats="stats" @select="openStatDetails" />

    <div class="grid-2">
      <AppCard title="Completed Previous Courses">
        <button type="button" class="detail-toggle" @click="toggleCompletedDetails">
          <span>{{ completedSummary }}</span>
          <strong>{{ showCompletedDetails ? 'Hide Details' : 'View Details' }}</strong>
        </button>
        <div v-if="showCompletedDetails" class="detail-panel">
          <AppTable :columns="completedColumns" :rows="dashboard.completed_courses || []">
            <template #cell-course_code="{ row }">
              <button type="button" class="course-link" @click.stop="selectCompletedCourse(row)">{{ row.course_code }}</button>
            </template>
            <template #cell-grade_point="{ row }">{{ Number(row.grade_point || 0).toFixed(2) }}</template>
            <template #empty><p class="state-text">No completed courses found yet.</p></template>
          </AppTable>
        </div>
        <div v-if="selectedCompletedCourse" class="course-detail-box">
          <h4 class="detail-title">{{ selectedCompletedCourse.course_code }} - {{ selectedCompletedCourse.course_title }}</h4>
          <p class="state-text">Completed In: {{ selectedCompletedCourse.semester_name || 'N/A' }} {{ selectedCompletedCourse.year || '' }}</p>
          <p class="state-text">Credit: {{ selectedCompletedCourse.credit }}</p>
          <p class="state-text">Grade: {{ selectedCompletedCourse.grade || 'N/A' }}</p>
          <p class="state-text">Grade Point / Course CGPA: {{ Number(selectedCompletedCourse.grade_point || 0).toFixed(2) }}</p>
          <p class="state-text">Passed: {{ selectedCompletedCourse.passed ? 'Yes' : 'No' }}</p>
        </div>
      </AppCard>
      <AppCard title="Current Registered Courses">
        <AppTable :columns="registeredColumns" :rows="dashboard.current_registered_courses || []">
          <template #empty><p class="state-text">No registered courses in the running term.</p></template>
        </AppTable>
      </AppCard>
    </div>

    <div class="grid-2">
      <AppCard title="Eligible Available Courses">
        <AppTable :columns="eligibleColumns" :rows="dashboard.eligible_available_courses || []">
          <template #empty><p class="state-text">No department-plan courses available for this academic level.</p></template>
        </AppTable>
      </AppCard>
      <AppCard title="Today&apos;s Classes">
        <AppTable :columns="classColumns" :rows="todayClasses">
          <template #empty><p class="state-text">No class scheduled for today.</p></template>
        </AppTable>
      </AppCard>
    </div>

    <div class="grid-2">
      <AppCard title="Recent Notifications">
        <AppTable :columns="notificationColumns" :rows="recentNotifications" />
      </AppCard>
      <AppCard title="Recent Registration Requests">
        <AppTable :columns="requestColumns" :rows="recentRequests">
          <template #cell-request_status="{ row }">
            <AppBadge :variant="statusVariant(row.request_status)">{{ row.request_status }}</AppBadge>
          </template>
        </AppTable>
      </AppCard>
    </div>
  </section>
</template>

<script>
import StudentStatsCards from '../../components/student/StudentStatsCards.vue';
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppBadge from '../../components/common/AppBadge.vue';
import { studentService } from '../../services/studentService';
import { formatCurrentDateTime } from '../../utils/dateTime';

export default {
  name: 'StudentDashboardView',
  components: { StudentStatsCards, AppCard, AppTable, AppBadge },
  data() {
    return {
      dashboard: {
        current_student_academic_level: '1.1',
        current_running_semester: '',
        completed_courses: [],
        current_registered_courses: [],
        eligible_available_courses: [],
        total_registered_courses: 0,
        total_registered_credits: 0,
        pending_requests_count: 0,
        unread_notifications_count: 0,
        registered_course_items: [],
        pending_request_items: [],
        todays_classes: [],
        recent_notifications: [],
        recent_requests: []
      },
      refreshTimer: null,
      clockTimer: null,
      currentDateTime: formatCurrentDateTime(),
      showCompletedDetails: false,
      selectedCompletedCourse: null
    };
  },
  computed: {
    stats() {
      return [
        {
          label: 'Current Level',
          value: this.dashboard.current_student_academic_level,
          details: ['Academic semester label like 1.1, 2.2, 4.3'],
          route: null
        },
        {
          label: 'Running Term',
          value: this.dashboard.current_running_semester,
          details: ['Current registration semester from semesters table'],
          route: null
        },
        {
          label: 'Pending Requests',
          value: this.dashboard.pending_requests_count,
          details: (this.dashboard.pending_request_items || []).slice(0, 3).map((item) => `${item.request_type} - ${item.course_code}`),
          route: '/student/registration-requests'
        },
        {
          label: 'Total Credits',
          value: this.dashboard.total_registered_credits,
          details: (this.dashboard.current_registered_courses || []).slice(0, 3).map((item) => `${item.course_code} - ${item.section_name}`),
          route: '/student/registered-courses'
        }
      ];
    },
    todayClasses() { return this.dashboard.todays_classes || []; },
    recentNotifications() { return this.dashboard.recent_notifications || []; },
    recentRequests() { return this.dashboard.recent_requests || []; },
    completedSummary() {
      const courses = this.dashboard.completed_courses || [];
      const avgGradePoint = courses.length
        ? (courses.reduce((sum, item) => sum + Number(item.grade_point || 0), 0) / courses.length).toFixed(2)
        : '0.00';
      return `${courses.length} completed courses, average grade point ${avgGradePoint}`;
    },
    completedColumns() { return [{ key: 'course_code', label: 'Course' }, { key: 'course_title', label: 'Title' }, { key: 'credit', label: 'Credit' }, { key: 'grade', label: 'Grade' }, { key: 'grade_point', label: 'Grade Point' }, { key: 'semester_name', label: 'Semester' }, { key: 'year', label: 'Year' }, { key: 'passed', label: 'Passed' }]; },
    registeredColumns() { return [{ key: 'course_code', label: 'Course' }, { key: 'course_title', label: 'Title' }, { key: 'credit', label: 'Credit' }, { key: 'section_name', label: 'Section' }, { key: 'instructor_name', label: 'Instructor' }, { key: 'day_of_week', label: 'Day' }, { key: 'start_time', label: 'Start' }, { key: 'end_time', label: 'End' }, { key: 'room_no', label: 'Room' }, { key: 'enrollment_status', label: 'Status' }]; },
    eligibleColumns() { return [{ key: 'course_code', label: 'Course' }, { key: 'course_title', label: 'Title' }, { key: 'credit', label: 'Credit' }, { key: 'section_name', label: 'Section' }, { key: 'available_seat', label: 'Seat' }, { key: 'prerequisite_status', label: 'Prerequisite' }, { key: 'addable_status', label: 'Addable' }]; },
    classColumns() { return [{ key: 'course_code', label: 'Course' }, { key: 'section_name', label: 'Section' }, { key: 'day_of_week', label: 'Day' }, { key: 'start_time', label: 'Start' }, { key: 'room_no', label: 'Room' }]; },
    notificationColumns() { return [{ key: 'title', label: 'Title' }, { key: 'message', label: 'Message' }, { key: 'created_at', label: 'Created At' }]; },
    requestColumns() { return [{ key: 'request_type', label: 'Type' }, { key: 'course_code', label: 'Course' }, { key: 'section_name', label: 'Section' }, { key: 'requested_at', label: 'Date' }, { key: 'request_status', label: 'Status' }]; }
  },
  async mounted() {
    await this.loadDashboard();
    this.refreshTimer = window.setInterval(this.loadDashboard, 10000);
    this.clockTimer = window.setInterval(() => {
      this.currentDateTime = formatCurrentDateTime();
    }, 1000);
    window.addEventListener('focus', this.loadDashboard);
  },
  beforeUnmount() {
    if (this.refreshTimer) {
      window.clearInterval(this.refreshTimer);
    }
    if (this.clockTimer) {
      window.clearInterval(this.clockTimer);
    }
    window.removeEventListener('focus', this.loadDashboard);
  },
  methods: {
    async loadDashboard() {
      this.dashboard = await studentService.getDashboardData();
      if (this.selectedCompletedCourse) {
        const refreshedCourse = (this.dashboard.completed_courses || []).find((item) => item.course_id === this.selectedCompletedCourse.course_id);
        this.selectedCompletedCourse = refreshedCourse || null;
      }
    },
    toggleCompletedDetails() {
      this.showCompletedDetails = !this.showCompletedDetails;
      if (!this.showCompletedDetails) {
        this.selectedCompletedCourse = null;
      }
    },
    selectCompletedCourse(course) {
      this.selectedCompletedCourse = course;
      this.showCompletedDetails = true;
    },
    openStatDetails(item) {
      if (!item?.route) {
        return;
      }
      this.$router.push(item.route);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    },
    statusVariant(status) { return status === 'approved' ? 'success' : status === 'rejected' ? 'danger' : 'warning'; }
  }
};
</script>

<style scoped>
.page-header {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.current-datetime,
.state-text {
  margin: 0;
  font-size: 13px;
  color: var(--muted);
}

.term-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.term-value {
  margin: 0;
  font-size: 26px;
  font-weight: 700;
  color: var(--primary);
}

.detail-toggle,
.course-link {
  border: 0;
  background: transparent;
  color: inherit;
  cursor: pointer;
}

.detail-toggle {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 12px;
  border-radius: 10px;
  background: #f5f9ff;
  margin-bottom: 12px;
}

.detail-panel {
  margin-bottom: 12px;
}

.course-link {
  color: var(--primary);
  font-weight: 700;
}

.course-detail-box {
  padding: 14px 16px;
  border: 1px solid #d9e6fa;
  border-radius: 12px;
  background: #f9fbff;
}

.detail-title {
  margin: 0 0 8px;
  color: var(--primary);
}

@media (max-width: 768px) {
  .term-grid {
    grid-template-columns: 1fr;
  }
}
</style>
