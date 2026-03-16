<template>
  <section class="stack">
    <h2 class="page-title">Manage Sections</h2>
    <p v-if="message" class="status-text">{{ message }}</p>
    <p v-if="error" class="status-text error-text">{{ error }}</p>
    <AppCard title="Section Setup Form">
      <div class="toolbar">
        <AppInput v-model="form.section_id" label="Section ID" placeholder="550" />
        <label class="field">
          <span>Course</span>
          <select v-model="form.course_id">
            <option value="">Select course</option>
            <option v-for="course in courses" :key="course.course_id" :value="course.course_id">{{ course.course_code }}</option>
          </select>
        </label>
        <label class="field">
          <span>Semester</span>
          <select v-model="form.semester_id">
            <option value="">Select semester</option>
            <option v-for="semester in semesters" :key="semester.semester_id" :value="semester.semester_id">{{ semester.semester_name }} {{ semester.year }}</option>
          </select>
        </label>
        <AppInput v-model="form.section_name" label="Section Name" placeholder="A" />
        <AppInput v-model="form.instructor_name" label="Instructor Name" placeholder="Dr. Rezaul Karim" />
        <AppInput v-model="form.room_no" label="Room No" placeholder="AB4-701" />
        <AppInput v-model="form.day_of_week" label="Day" placeholder="Sunday" />
        <AppInput v-model="form.start_time" label="Start Time" placeholder="10:00:00" />
        <AppInput v-model="form.end_time" label="End Time" placeholder="11:30:00" />
        <AppInput v-model="form.seat_limit" label="Seat Limit" placeholder="40" />
        <AppInput v-model="form.seat_taken" label="Seat Taken" placeholder="35" />
      </div>
      <AppButton @click="saveSection">{{ form.section_id && editing ? 'Update Section' : 'Save Section' }}</AppButton>
    </AppCard>
    <AppCard title="Section List">
      <AppTable :columns="columns" :rows="sections">
        <template #cell-action="{ row }">
          <div class="actions">
            <AppButton variant="secondary" @click="editSection(row)">Edit</AppButton>
            <AppButton variant="danger" @click="deleteSection(row)">Delete</AppButton>
          </div>
        </template>
      </AppTable>
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppInput from '../../components/common/AppInput.vue';
import AppButton from '../../components/common/AppButton.vue';
import AppTable from '../../components/common/AppTable.vue';
import { adminService } from '../../services/adminService';

const emptyForm = () => ({
  section_id: '',
  course_id: '',
  semester_id: '',
  section_name: '',
  instructor_name: '',
  room_no: '',
  day_of_week: '',
  start_time: '',
  end_time: '',
  seat_limit: '',
  seat_taken: ''
});

export default {
  name: 'AdminManageSectionsView',
  components: { AppCard, AppInput, AppButton, AppTable },
  data() { return { sections: [], courses: [], semesters: [], form: emptyForm(), editing: false, message: '', error: '' }; },
  computed: { columns() { return [{ key: 'course_code', label: 'Course' }, { key: 'semester_name', label: 'Semester' }, { key: 'section_name', label: 'Section Name' }, { key: 'instructor_name', label: 'Instructor Name' }, { key: 'room_no', label: 'Room No' }, { key: 'day_of_week', label: 'Day' }, { key: 'start_time', label: 'Start Time' }, { key: 'end_time', label: 'End Time' }, { key: 'seat_limit', label: 'Seat Limit' }, { key: 'seat_taken', label: 'Seat Taken' }, { key: 'status', label: 'Status' }, { key: 'action', label: 'Action' }]; } },
  async mounted() { await this.loadData(); },
  methods: {
    async loadData() {
      [this.sections, this.courses, this.semesters] = await Promise.all([
        adminService.getSections(),
        adminService.getCourses(),
        adminService.getSemesters()
      ]);
    },
    editSection(row) {
      this.form = {
        section_id: row.section_id,
        course_id: this.courses.find((item) => item.course_code === row.course_code)?.course_id || '',
        semester_id: this.semesters.find((item) => item.semester_name === row.semester_name && Number(item.year) === Number(row.year))?.semester_id || '',
        section_name: row.section_name,
        instructor_name: row.instructor_name,
        room_no: row.room_no,
        day_of_week: row.day_of_week,
        start_time: row.start_time,
        end_time: row.end_time,
        seat_limit: row.seat_limit,
        seat_taken: row.seat_taken
      };
      this.editing = true;
    },
    async saveSection() {
      this.message = '';
      this.error = '';
      try {
        const payload = {
          ...this.form,
          section_id: Number(this.form.section_id),
          course_id: Number(this.form.course_id),
          semester_id: Number(this.form.semester_id),
          seat_limit: Number(this.form.seat_limit),
          seat_taken: Number(this.form.seat_taken)
        };
        if (this.editing) {
          await adminService.updateSection(payload);
          this.message = 'Section updated successfully.';
        } else {
          await adminService.createSection(payload);
          this.message = 'Section created successfully.';
        }
        this.form = emptyForm();
        this.editing = false;
        await this.loadData();
      } catch (error) {
        this.error = error.message || 'Failed to save section.';
      }
    },
    async deleteSection(row) {
      this.message = '';
      this.error = '';
      try {
        await adminService.deleteSection(row.section_id);
        this.message = 'Section deleted successfully.';
        await this.loadData();
      } catch (error) {
        this.error = error.message || 'Failed to delete section.';
      }
    }
  }
};
</script>

<style scoped>
.field { display: flex; flex-direction: column; gap: 6px; font-size: 13px; color: var(--muted); }
select { border: 1px solid #c9d8ef; border-radius: 8px; height: 38px; padding: 0 10px; color: var(--text); background: #fff; }
.actions { display: flex; gap: 8px; }
.status-text { margin: 0; font-size: 13px; color: var(--muted); }
.error-text { color: var(--danger); }
</style>
