<template>
  <section class="stack">
    <h2 class="page-title">Manage Students</h2>
    <p v-if="message" class="status-text">{{ message }}</p>
    <p v-if="error" class="status-text error-text">{{ error }}</p>
    <AppCard title="Student Form">
      <div class="grid-2">
        <AppInput v-model="form.full_name" label="Full Name" placeholder="Mahmudul Hasan" />
        <AppInput v-model="form.student_id_no" label="Student ID" placeholder="2021-1-60-123" />
        <AppInput v-model="form.email" label="Email" placeholder="student@scrs.com" />
        <AppInput v-model="form.password" label="Password" type="password" placeholder="123456" />
        <AppInput v-model="form.phone" label="Phone" placeholder="01711111111" />
        <AppInput v-model="form.cgpa" label="CGPA" placeholder="3.50" />
        <AppInput v-model="form.completed_credits" label="Completed Credits" placeholder="60" />
        <AppInput v-model="form.max_credit_limit" label="Max Credit Limit" placeholder="15" />
        <label class="field">
          <span>Department</span>
          <select v-model="form.department_id">
            <option value="">Select department</option>
            <option v-for="department in departments" :key="department.department_id" :value="department.department_id">
              {{ department.department_name }}
            </option>
          </select>
        </label>
        <label class="field">
          <span>Advisor</span>
          <select v-model="form.advisor_id">
            <option value="">Select advisor</option>
            <option v-for="advisor in advisors" :key="advisor.advisor_id" :value="advisor.advisor_id">
              {{ advisor.full_name }}
            </option>
          </select>
        </label>
      </div>
      <div class="toolbar">
        <AppButton @click="saveStudent">{{ form.student_id ? 'Update Student' : 'Add Student' }}</AppButton>
        <AppButton variant="secondary" @click="resetForm">Clear</AppButton>
      </div>
    </AppCard>
    <AppCard>
      <AppTable :columns="columns" :rows="students">
        <template #cell-status="{ row }"><AppBadge :variant="row.status === 'active' ? 'success' : 'warning'">{{ row.status }}</AppBadge></template>
        <template #cell-action="{ row }">
          <div class="actions">
            <AppButton variant="secondary" @click="editStudent(row)">Edit</AppButton>
            <AppButton variant="danger" @click="deleteStudent(row)">Delete</AppButton>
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
  student_id: '',
  full_name: '',
  student_id_no: '',
  email: '',
  password: '',
  phone: '',
  department_id: '',
  advisor_id: '',
  cgpa: '',
  completed_credits: '',
  max_credit_limit: ''
});

export default {
  name: 'AdminManageStudentsView',
  components: { AppCard, AppTable, AppButton, AppBadge, AppInput },
  data() { return { students: [], departments: [], advisors: [], form: emptyForm(), message: '', error: '' }; },
  computed: {
    columns() { return [{ key: 'full_name', label: 'Name' }, { key: 'student_id_no', label: 'Student ID' }, { key: 'email', label: 'Email' }, { key: 'department_name', label: 'Department' }, { key: 'semester', label: 'Semester' }, { key: 'advisor_name', label: 'Advisor' }, { key: 'status', label: 'Status' }, { key: 'action', label: 'Action' }]; }
  },
  async mounted() { await this.loadData(); },
  methods: {
    async loadData() {
      [this.students, this.departments, this.advisors] = await Promise.all([
        adminService.getStudents(),
        adminService.getDepartments(),
        adminService.getAdvisors()
      ]);
    },
    editStudent(row) {
      this.form = {
        student_id: row.student_id,
        full_name: row.full_name,
        student_id_no: row.student_id_no,
        email: row.email,
        password: '',
        phone: row.phone || '',
        department_id: this.departments.find((item) => item.department_name === row.department_name)?.department_id || '',
        advisor_id: this.advisors.find((item) => item.full_name === row.advisor_name)?.advisor_id || '',
        cgpa: row.cgpa ?? '',
        completed_credits: row.completed_credits ?? '',
        max_credit_limit: row.max_credit_limit ?? ''
      };
    },
    async saveStudent() {
      this.message = '';
      this.error = '';
      try {
        const payload = {
          ...this.form,
          department_id: Number(this.form.department_id),
          advisor_id: this.form.advisor_id ? Number(this.form.advisor_id) : null
        };
        if (this.form.student_id) {
          await adminService.updateStudent(payload);
          this.message = 'Student updated successfully.';
        } else {
          await adminService.createStudent(payload);
          this.message = 'Student created successfully.';
        }
        this.resetForm();
        await this.loadData();
      } catch (error) {
        this.error = error.message || 'Failed to save student.';
      }
    },
    async deleteStudent(row) {
      this.message = '';
      this.error = '';
      try {
        await adminService.deleteStudent(row.student_id);
        this.message = 'Student deleted successfully.';
        await this.loadData();
      } catch (error) {
        this.error = error.message || 'Failed to delete student.';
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
