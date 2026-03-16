<template>
  <section class="stack">
    <h2 class="page-title">Manage Advisors</h2>
    <p v-if="message" class="status-text">{{ message }}</p>
    <p v-if="error" class="status-text error-text">{{ error }}</p>
    <AppCard title="Advisor Form">
      <div class="grid-2">
        <AppInput v-model="form.full_name" label="Full Name" placeholder="Dr. Farhana Rahman" />
        <AppInput v-model="form.email" label="Email" placeholder="advisor@scrs.com" />
        <AppInput v-model="form.password" label="Password" type="password" placeholder="123456" />
        <AppInput v-model="form.phone" label="Phone" placeholder="01722222222" />
        <AppInput v-model="form.designation" label="Designation" placeholder="Associate Professor" />
        <label class="field">
          <span>Department</span>
          <select v-model="form.department_id">
            <option value="">Select department</option>
            <option v-for="department in departments" :key="department.department_id" :value="department.department_id">
              {{ department.department_name }}
            </option>
          </select>
        </label>
      </div>
      <div class="toolbar">
        <AppButton @click="saveAdvisor">{{ form.advisor_id ? 'Update Advisor' : 'Add Advisor' }}</AppButton>
        <AppButton variant="secondary" @click="resetForm">Clear</AppButton>
      </div>
    </AppCard>
    <AppCard>
      <AppTable :columns="columns" :rows="advisors">
        <template #cell-status="{ row }"><AppBadge :variant="row.status === 'active' ? 'success' : 'warning'">{{ row.status }}</AppBadge></template>
        <template #cell-action="{ row }">
          <div class="actions">
            <AppButton variant="secondary" @click="editAdvisor(row)">Edit</AppButton>
            <AppButton variant="danger" @click="deleteAdvisor(row)">Delete</AppButton>
          </div>
        </template>
      </AppTable>
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppButton from '../../components/common/AppButton.vue';
import AppBadge from '../../components/common/AppBadge.vue';
import AppInput from '../../components/common/AppInput.vue';
import { adminService } from '../../services/adminService';

const emptyForm = () => ({
  advisor_id: '',
  full_name: '',
  email: '',
  password: '',
  phone: '',
  designation: '',
  department_id: ''
});

export default {
  name: 'AdminManageAdvisorsView',
  components: { AppCard, AppTable, AppButton, AppBadge, AppInput },
  data() { return { advisors: [], departments: [], form: emptyForm(), message: '', error: '' }; },
  computed: {
    columns() { return [{ key: 'full_name', label: 'Name' }, { key: 'email', label: 'Email' }, { key: 'department_name', label: 'Department' }, { key: 'designation', label: 'Designation' }, { key: 'status', label: 'Status' }, { key: 'action', label: 'Action' }]; }
  },
  async mounted() { await this.loadData(); },
  methods: {
    async loadData() {
      [this.advisors, this.departments] = await Promise.all([
        adminService.getAdvisors(),
        adminService.getDepartments()
      ]);
    },
    editAdvisor(row) {
      this.form = {
        advisor_id: row.advisor_id,
        full_name: row.full_name,
        email: row.email,
        password: '',
        phone: row.phone || '',
        designation: row.designation || '',
        department_id: this.departments.find((item) => item.department_name === row.department_name)?.department_id || ''
      };
    },
    async saveAdvisor() {
      this.message = '';
      this.error = '';
      try {
        const payload = { ...this.form, department_id: Number(this.form.department_id) };
        if (this.form.advisor_id) {
          await adminService.updateAdvisor(payload);
          this.message = 'Advisor updated successfully.';
        } else {
          await adminService.createAdvisor(payload);
          this.message = 'Advisor created successfully.';
        }
        this.resetForm();
        await this.loadData();
      } catch (error) {
        this.error = error.message || 'Failed to save advisor.';
      }
    },
    async deleteAdvisor(row) {
      this.message = '';
      this.error = '';
      try {
        await adminService.deleteAdvisor(row.advisor_id);
        this.message = 'Advisor deleted successfully.';
        await this.loadData();
      } catch (error) {
        this.error = error.message || 'Failed to delete advisor.';
      }
    },
    resetForm() {
      this.form = emptyForm();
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
