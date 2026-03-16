<template>
  <section class="stack">
    <h2 class="page-title">Manage Semesters</h2>
    <p v-if="message" class="status-text">{{ message }}</p>
    <p v-if="error" class="status-text error-text">{{ error }}</p>
    <AppCard title="Semester Form">
      <div class="toolbar">
        <AppInput v-model="form.semester_name" label="Semester Name" placeholder="Spring" />
        <AppInput v-model="form.year" label="Year" placeholder="2026" />
        <AppInput v-model="form.start_date" label="Start Date" placeholder="2026-01-10" />
        <AppInput v-model="form.end_date" label="End Date" placeholder="2026-05-10" />
        <AppInput v-model="form.add_drop_deadline" label="Add/Drop Deadline" placeholder="2026-03-12" />
        <AppInput v-model="form.status" label="Status" placeholder="active" />
      </div>
      <div class="toolbar">
        <AppButton @click="saveSemester">{{ form.semester_id ? 'Update Semester' : 'Add Semester' }}</AppButton>
        <AppButton variant="secondary" @click="resetForm">Clear</AppButton>
      </div>
    </AppCard>
    <AppCard title="Semester List">
      <AppTable :columns="columns" :rows="semesters">
        <template #cell-action="{ row }">
          <div class="actions">
            <AppButton variant="secondary" @click="editSemester(row)">Edit</AppButton>
            <AppButton variant="danger" @click="deleteSemester(row)">Delete</AppButton>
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
  semester_id: '',
  semester_name: '',
  year: '',
  start_date: '',
  end_date: '',
  add_drop_deadline: '',
  status: ''
});

export default {
  name: 'AdminManageSemestersView',
  components: { AppCard, AppInput, AppButton, AppTable },
  data() { return { semesters: [], form: emptyForm(), message: '', error: '' }; },
  computed: { columns() { return [{ key: 'semester_name', label: 'Semester Name' }, { key: 'year', label: 'Year' }, { key: 'start_date', label: 'Start Date' }, { key: 'end_date', label: 'End Date' }, { key: 'add_drop_deadline', label: 'Add/Drop Deadline' }, { key: 'status', label: 'Status' }, { key: 'action', label: 'Action' }]; } },
  async mounted() { await this.loadSemesters(); },
  methods: {
    async loadSemesters() {
      this.semesters = await adminService.getSemesters();
    },
    editSemester(row) {
      this.form = { ...row };
    },
    async saveSemester() {
      this.message = '';
      this.error = '';
      try {
        const payload = { ...this.form, year: Number(this.form.year) };
        if (this.form.semester_id) {
          await adminService.updateSemester(payload);
          this.message = 'Semester updated successfully.';
        } else {
          await adminService.createSemester(payload);
          this.message = 'Semester created successfully.';
        }
        this.resetForm();
        await this.loadSemesters();
      } catch (error) {
        this.error = error.message || 'Failed to save semester.';
      }
    },
    async deleteSemester(row) {
      this.message = '';
      this.error = '';
      try {
        await adminService.deleteSemester(row.semester_id);
        this.message = 'Semester deleted successfully.';
        await this.loadSemesters();
      } catch (error) {
        this.error = error.message || 'Failed to delete semester.';
      }
    },
    resetForm() {
      this.form = emptyForm();
    }
  }
};
</script>

<style scoped>
.actions { display: flex; gap: 8px; }
.status-text { margin: 0; font-size: 13px; color: var(--muted); }
.error-text { color: var(--danger); }
</style>
