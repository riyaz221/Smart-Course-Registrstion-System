<template>
  <section class="stack">
    <h2 class="page-title">Available Courses</h2>
    <div class="toolbar">
      <AppInput v-model="filters.course_code" label="Search by course code" placeholder="CSE311" />
      <AppInput v-model="filters.course_title" label="Search by course title" placeholder="Database" />
      <AppInput v-model="filters.semester_name" label="Filter by semester" placeholder="Spring" />
      <AppInput v-model="filters.day_of_week" label="Filter by day" placeholder="Sunday" />
      <AppInput v-model="filters.section_name" label="Filter by section" placeholder="A" />
    </div>
    <AppCard title="Remaining Courses For Current Academic Level">
      <p class="state-text">Current academic level: {{ academicLevel }}</p>
      <p class="state-text">Running registration term: {{ runningSemester }}</p>
      <p class="state-text">Credit usage: {{ projectedCredits.toFixed(1) }} / {{ maxCreditLimit.toFixed(1) }}</p>
      <p v-if="message" class="state-text">{{ message }}</p>
      <p v-if="error" class="state-text error-text">{{ error }}</p>
      <AppTable :columns="columns" :rows="filteredCourses">
        <template #cell-time="{ row }">{{ formatTime(row.start_time) }} - {{ formatTime(row.end_time) }}</template>
        <template #cell-addable_status="{ row }">{{ row.addable_status }}</template>
        <template #cell-action="{ row }">
          <AppButton :disabled="row.addable_status !== 'Eligible'" @click="selectCourse(row)">
            {{ isSelected(row.section_id) ? 'Selected' : 'Select' }}
          </AppButton>
        </template>
        <template #empty><p class="state-text">No remaining eligible course sections found.</p></template>
      </AppTable>
      <div class="action-row">
        <AppButton variant="secondary" @click="$router.push('/student/add-course')">Go To Add Course</AppButton>
      </div>
    </AppCard>
  </section>
</template>

<script>
import AppInput from '../../components/common/AppInput.vue';
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppButton from '../../components/common/AppButton.vue';
import { studentService } from '../../services/studentService';
import { formatTimeOnly } from '../../utils/dateTime';

export default {
  name: 'StudentAvailableCoursesView',
  components: { AppInput, AppCard, AppTable, AppButton },
  data() {
    return {
      courses: [],
      academicLevel: '1.1',
      runningSemester: '',
      maxCreditLimit: 15,
      registeredCredits: 0,
      pendingAddCredits: 0,
      message: '',
      error: '',
      filters: { course_code: '', course_title: '', semester_name: '', day_of_week: '', section_name: '' }
    };
  },
  computed: {
    columns() {
      return [
        { key: 'course_code', label: 'Course Code' },
        { key: 'course_title', label: 'Course Title' },
        { key: 'credit', label: 'Credit' },
        { key: 'section_name', label: 'Section' },
        { key: 'instructor_name', label: 'Instructor' },
        { key: 'day_of_week', label: 'Day' },
        { key: 'time', label: 'Time' },
        { key: 'room_no', label: 'Room' },
        { key: 'available_seat', label: 'Available Seat' },
        { key: 'prerequisite_status', label: 'Prerequisite' },
        { key: 'addable_status', label: 'Status' },
        { key: 'action', label: 'Action' }
      ];
    },
    filteredCourses() {
      return this.courses.filter((item) =>
        item.course_code.toLowerCase().includes(this.filters.course_code.toLowerCase()) &&
        item.course_title.toLowerCase().includes(this.filters.course_title.toLowerCase()) &&
        item.semester_name.toLowerCase().includes(this.filters.semester_name.toLowerCase()) &&
        item.day_of_week.toLowerCase().includes(this.filters.day_of_week.toLowerCase()) &&
        item.section_name.toLowerCase().includes(this.filters.section_name.toLowerCase())
      );
    },
    selectedCredits() {
      return 0;
    },
    projectedCredits() {
      return this.registeredCredits + this.pendingAddCredits + this.selectedCredits;
    }
  },
  async mounted() {
    await this.loadPageData();
  },
  methods: {
    formatTime(value) {
      return formatTimeOnly(value);
    },
    async loadPageData() {
      const [courses, profile, registeredCourses, requests] = await Promise.all([
        studentService.getAvailableCourses(),
        studentService.getProfile(),
        studentService.getCurrentRegisteredCourses(),
        studentService.getRegistrationRequests()
      ]);

      this.courses = courses;
      this.academicLevel = profile.current_student_academic_level || profile.semester || '1.1';
      this.runningSemester = profile.current_running_semester || '';
      this.maxCreditLimit = Number(profile.max_credit_limit || 0);
      this.registeredCredits = registeredCourses.reduce((sum, item) => sum + Number(item.credit || 0), 0);
      this.pendingAddCredits = requests
        .filter((item) => item.request_type === 'add' && item.request_status === 'pending')
        .reduce((sum, item) => sum + Number(item.credit || 0), 0);
    },
    loadSelectedSections() {
      try {
        return JSON.parse(sessionStorage.getItem('scrs_selected_add_sections') || '[]');
      } catch (error) {
        return [];
      }
    },
    isSelected(sectionId) {
      return this.loadSelectedSections().includes(sectionId);
    },
    selectCourse(row) {
      this.message = '';
      this.error = '';

      if (row.addable_status !== 'Eligible') {
        this.error = row.addable_status;
        return;
      }

      const selectedIds = this.loadSelectedSections();
      if (selectedIds.includes(row.section_id)) {
        this.message = `${row.course_code} section ${row.section_name} is already selected for the add plan.`;
        return;
      }

      if (selectedIds.length >= 5) {
        this.error = 'You can select at most 5 courses.';
        return;
      }

      const projectedCredits = this.projectedCredits + Number(row.credit || 0);
      if (this.maxCreditLimit > 0 && projectedCredits > this.maxCreditLimit) {
        this.error = 'Credit Limit Exceeded';
        return;
      }

      sessionStorage.setItem('scrs_selected_add_sections', JSON.stringify([...selectedIds, row.section_id]));
      this.message = `${row.course_code} section ${row.section_name} added to your add-course plan.`;
    }
  }
};
</script>

<style scoped>
.state-text {
  margin: 0 0 10px;
  font-size: 13px;
  color: var(--muted);
}

.error-text {
  color: var(--danger);
}

.action-row {
  margin-top: 12px;
}
</style>
