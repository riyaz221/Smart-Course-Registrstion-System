<template>
  <section class="stack">
    <h2 class="page-title">Add Course</h2>
    <AppCard title="Selection Rules">
      <p class="note">Choose 1 to 4 courses from your current department and academic semester plan within your credit limit.</p>
      <p class="note">Current academic level: {{ academicLevel }}</p>
      <p class="note">Running registration term: {{ runningSemester }}</p>
    </AppCard>

    <AppCard title="Eligible Course Sections">
      <AppTable :columns="availableColumns" :rows="availableCourses">
        <template #cell-select="{ row }">
          <input
            type="checkbox"
            :checked="selectedSectionIds.includes(row.section_id)"
            :disabled="row.addable_status !== 'Eligible'"
            @change="toggleSelection(row)"
          />
        </template>
        <template #empty><p class="note">No eligible courses available for selection.</p></template>
      </AppTable>
    </AppCard>

    <AppCard title="Selected Courses">
      <AppTable :columns="columns" :rows="selectedCourses" />
      <p><strong>Total Selected Credits:</strong> {{ totalCredits }}</p>
      <p><strong>Total Selected Courses:</strong> {{ selectedCourses.length }}</p>
    </AppCard>
    <div v-if="message" class="note">{{ message }}</div>
    <div v-if="error" class="note danger-note">{{ error }}</div>
    <div class="note" :class="{ 'danger-note': projectedCredits > maxCreditLimit }">
      Credit limit: {{ projectedCredits }} / {{ maxCreditLimit }}
    </div>
    <div style="display:flex; gap:10px;">
      <AppButton :disabled="isLimitExceeded" @click="submitAddRequest">Submit Add Request</AppButton>
      <AppButton variant="secondary" @click="clearSelection">Clear Selection</AppButton>
    </div>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppButton from '../../components/common/AppButton.vue';
import { studentService } from '../../services/studentService';

export default {
  name: 'StudentAddCourseView',
  components: { AppCard, AppTable, AppButton },
  data() {
    return {
      availableCourses: [],
      selectedCourses: [],
      selectedSectionIds: [],
      academicLevel: '1.1',
      runningSemester: '',
      maxCreditLimit: 15,
      registeredCredits: 0,
      pendingAddCredits: 0,
      message: '',
      error: ''
    };
  },
  computed: {
    availableColumns() {
      return [
        { key: 'select', label: 'Select' },
        { key: 'course_code', label: 'Course Code' },
        { key: 'course_title', label: 'Course Title' },
        { key: 'credit', label: 'Credit' },
        { key: 'section_name', label: 'Section' },
        { key: 'available_seat', label: 'Seat' },
        { key: 'prerequisite_status', label: 'Prerequisite' },
        { key: 'addable_status', label: 'Status' }
      ];
    },
    columns() { return [{ key: 'course_code', label: 'Course Code' }, { key: 'course_title', label: 'Course Title' }, { key: 'credit', label: 'Credit' }, { key: 'section_name', label: 'Section' }]; },
    totalCredits() { return this.selectedCourses.reduce((sum, item) => sum + Number(item.credit || 0), 0); },
    projectedCredits() { return this.registeredCredits + this.pendingAddCredits + this.totalCredits; },
    isLimitExceeded() { return this.maxCreditLimit > 0 && this.projectedCredits > this.maxCreditLimit; }
  },
  async mounted() {
    await this.loadPageData();
  },
  methods: {
    async loadPageData() {
      const [courses, profile, registeredCourses, requests] = await Promise.all([
        studentService.getAvailableCourses(),
        studentService.getProfile(),
        studentService.getCurrentRegisteredCourses(),
        studentService.getRegistrationRequests()
      ]);
      this.availableCourses = courses;
      this.academicLevel = profile.current_student_academic_level || profile.semester || '1.1';
      this.runningSemester = profile.current_running_semester || '';
      this.maxCreditLimit = Number(profile.max_credit_limit || 0);
      this.registeredCredits = registeredCourses.reduce((sum, item) => sum + Number(item.credit || 0), 0);
      this.pendingAddCredits = requests
        .filter((item) => item.request_type === 'add' && item.request_status === 'pending')
        .reduce((sum, item) => sum + Number(item.credit || 0), 0);
      this.selectedSectionIds = this.loadSelectedSections().filter((sectionId) => courses.some((item) => item.section_id === sectionId));
      this.syncSelectedCourses();
      if (this.isLimitExceeded) {
        this.error = `Credit limit exceeded. Current registered credits plus selection is ${this.projectedCredits}.`;
      }
    },
    loadSelectedSections() {
      try {
        return JSON.parse(sessionStorage.getItem('scrs_selected_add_sections') || '[]');
      } catch (error) {
        return [];
      }
    },
    syncSelectedCourses() {
      this.selectedCourses = this.availableCourses.filter((item) => this.selectedSectionIds.includes(item.section_id));
      sessionStorage.setItem('scrs_selected_add_sections', JSON.stringify(this.selectedSectionIds));
    },
    toggleSelection(row) {
      this.message = '';
      this.error = '';
      if (row.addable_status !== 'Eligible') {
        this.error = row.addable_status;
        return;
      }

      const exists = this.selectedSectionIds.includes(row.section_id);
      if (exists) {
        this.selectedSectionIds = this.selectedSectionIds.filter((id) => id !== row.section_id);
        this.syncSelectedCourses();
        return;
      }

      const existingSameCourse = this.selectedCourses.find((item) => item.course_code === row.course_code);
      if (existingSameCourse) {
        this.selectedSectionIds = this.selectedSectionIds.filter((id) => id !== existingSameCourse.section_id);
        this.message = `${row.course_code} already had section ${existingSameCourse.section_name}. Replaced with section ${row.section_name}.`;
      }

      if (this.selectedSectionIds.length >= 4) {
        this.error = 'You can choose at most 4 courses.';
        return;
      }

      this.selectedSectionIds = [...this.selectedSectionIds, row.section_id];
      this.syncSelectedCourses();
    },
    clearSelection() {
      this.selectedSectionIds = [];
      this.selectedCourses = [];
      sessionStorage.removeItem('scrs_selected_add_sections');
      this.message = 'Selected sections cleared.';
      this.error = '';
    },
    async submitAddRequest() {
      this.message = '';
      this.error = '';
      if (this.selectedCourses.length < 1 || this.selectedCourses.length > 4) {
        this.error = 'Please select between 1 and 4 courses first.';
        return;
      }
      const uniqueCourseCodes = new Set(this.selectedCourses.map((item) => item.course_code));
      if (uniqueCourseCodes.size !== this.selectedCourses.length) {
        this.error = 'Please select only one section per course.';
        return;
      }
      if (this.isLimitExceeded) {
        this.error = `Credit limit exceeded. Maximum allowed is ${this.maxCreditLimit}.`;
        return;
      }

      try {
        await studentService.addRequest({
          section_ids: this.selectedCourses.map((item) => item.section_id)
        });
        sessionStorage.removeItem('scrs_selected_add_sections');
        this.selectedSectionIds = [];
        this.selectedCourses = [];
        this.message = 'Add request submitted successfully. Advisor has been notified for approval, and once approved it will appear on the student dashboard.';
        await this.loadPageData();
      } catch (error) {
        this.error = error.message || 'Failed to submit add request.';
      }
    }
  }
};
</script>
