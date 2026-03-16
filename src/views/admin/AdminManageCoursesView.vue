<template>
  <section class="stack">
    <h2 class="page-title">Manage Courses</h2>
    <p v-if="message" class="status-text">{{ message }}</p>
    <p v-if="error" class="status-text error-text">{{ error }}</p>
    <AppCard title="Course Setup">
      <div class="grid-2">
        <AppInput v-model="form.course_code" label="Course Code" placeholder="CSE401" />
        <AppInput v-model="form.course_title" label="Course Title" placeholder="Advanced Algorithms" />
        <AppInput v-model="form.credit" label="Credit" placeholder="3.0" />
        <label class="field">
          <span>Department</span>
          <select v-model="form.department_id">
            <option value="">Select department</option>
            <option v-for="department in departments" :key="department.department_id" :value="department.department_id">{{ department.department_name }}</option>
          </select>
        </label>
      </div>
      <AppInput v-model="form.description" label="Description" placeholder="Course description" />
      <AppButton style="margin-top:10px;" @click="saveCourse">{{ form.course_id ? 'Update Course' : 'Save Course' }}</AppButton>
    </AppCard>
    <AppCard title="Prerequisite UI Section">
      <AppInput v-model="form.prerequisite" label="Prerequisite Course Code" placeholder="CSE301" />
    </AppCard>
    <AppCard title="Course List">
      <AppTable :columns="columns" :rows="courses">
        <template #cell-action="{ row }">
          <div class="actions">
            <AppButton variant="secondary" @click="editCourse(row)">Edit</AppButton>
            <AppButton variant="danger" @click="deleteCourse(row)">Delete</AppButton>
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
  course_id: '',
  course_code: '',
  course_title: '',
  credit: '',
  department_id: '',
  description: '',
  prerequisite: ''
});

export default {
  name: 'AdminManageCoursesView',
  components: { AppCard, AppInput, AppButton, AppTable },
  data() { return { courses: [], departments: [], form: emptyForm(), message: '', error: '' }; },
  computed: { columns() { return [{ key: 'course_code', label: 'Course Code' }, { key: 'course_title', label: 'Course Title' }, { key: 'credit', label: 'Credit' }, { key: 'department_name', label: 'Department' }, { key: 'description', label: 'Description' }, { key: 'status', label: 'Status' }, { key: 'action', label: 'Action' }]; } },
  async mounted() { await this.loadData(); },
  methods: {
    async loadData() {
      [this.courses, this.departments] = await Promise.all([adminService.getCourses(), adminService.getDepartments()]);
    },
    editCourse(row) {
      this.form = {
        course_id: row.course_id,
        course_code: row.course_code,
        course_title: row.course_title,
        credit: row.credit,
        department_id: this.departments.find((item) => item.department_name === row.department_name)?.department_id || '',
        description: row.description || '',
        prerequisite: row.prerequisite || ''
      };
    },
    async saveCourse() {
      this.message = '';
      this.error = '';
      try {
        const payload = { ...this.form, department_id: Number(this.form.department_id), credit: Number(this.form.credit) };
        if (this.form.course_id) {
          await adminService.updateCourse(payload);
          this.message = 'Course updated successfully.';
        } else {
          await adminService.createCourse(payload);
          this.message = 'Course created successfully.';
        }
        this.form = emptyForm();
        await this.loadData();
      } catch (error) {
        this.error = error.message || 'Failed to save course.';
      }
    },
    async deleteCourse(row) {
      this.message = '';
      this.error = '';
      try {
        await adminService.deleteCourse(row.course_id);
        this.message = 'Course deleted successfully.';
        await this.loadData();
      } catch (error) {
        this.error = error.message || 'Failed to delete course.';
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
