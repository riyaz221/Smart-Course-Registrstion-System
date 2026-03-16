<template>
  <section class="stack">
    <h2 class="page-title">Manage Departments</h2>
    <p v-if="message" class="status-text">{{ message }}</p>
    <p v-if="error" class="status-text error-text">{{ error }}</p>
    <AppCard title="Department Form">
      <div class="grid-2">
        <AppInput v-model="form.department_name" label="Department Name" placeholder="Computer Science and Engineering" />
        <AppInput v-model="form.department_code" label="Department Code" placeholder="CSE" />
      </div>
      <div class="toolbar">
        <AppButton style="margin-top:10px;" @click="saveDepartment">{{ form.department_id ? 'Update Department' : 'Add Department' }}</AppButton>
        <AppButton style="margin-top:10px;" variant="secondary" @click="resetForm">Clear</AppButton>
      </div>
    </AppCard>
    <AppCard title="Department List">
      <AppTable :columns="columns" :rows="departments">
        <template #cell-action="{ row }">
          <div class="actions">
            <AppButton variant="secondary" @click="editDepartment(row)">Edit</AppButton>
            <AppButton variant="danger" @click="deleteDepartment(row)">Delete</AppButton>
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
  department_id: '',
  department_name: '',
  department_code: ''
});

export default {
  name: 'AdminManageDepartmentsView',
  components: { AppCard, AppInput, AppButton, AppTable },
  data() { return { departments: [], form: emptyForm(), message: '', error: '' }; },
  computed: { columns() { return [{ key: 'department_name', label: 'Department Name' }, { key: 'department_code', label: 'Department Code' }, { key: 'action', label: 'Action' }]; } },
  async mounted() { await this.loadDepartments(); },
  methods: {
    async loadDepartments() {
      this.departments = await adminService.getDepartments();
    },
    editDepartment(row) {
      this.form = { department_id: row.department_id, department_name: row.department_name, department_code: row.department_code };
    },
    async saveDepartment() {
      this.message = '';
      this.error = '';
      try {
        if (this.form.department_id) {
          await adminService.updateDepartment(this.form);
          this.message = 'Department updated successfully.';
        } else {
          await adminService.createDepartment(this.form);
          this.message = 'Department created successfully.';
        }
        this.resetForm();
        await this.loadDepartments();
      } catch (error) {
        this.error = error.message || 'Failed to save department.';
      }
    },
    async deleteDepartment(row) {
      this.message = '';
      this.error = '';
      try {
        await adminService.deleteDepartment(row.department_id);
        this.message = 'Department deleted successfully.';
        await this.loadDepartments();
      } catch (error) {
        this.error = error.message || 'Failed to delete department.';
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
