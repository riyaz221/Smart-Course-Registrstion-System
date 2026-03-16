<template>
  <section class="stack">
    <h2 class="page-title">Assigned Students</h2>
    <AppCard>
      <AppTable :columns="columns" :rows="students">
        <template #cell-action><AppButton variant="secondary">View</AppButton></template>
      </AppTable>
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppButton from '../../components/common/AppButton.vue';
import { advisorService } from '../../services/advisorService';

export default {
  name: 'AdvisorAssignedStudentsView',
  components: { AppCard, AppTable, AppButton },
  data() { return { students: [] }; },
  computed: {
    columns() { return [{ key: 'student_name', label: 'Student Name' }, { key: 'student_id_no', label: 'Student ID' }, { key: 'department_name', label: 'Department' }, { key: 'semester', label: 'Semester' }, { key: 'cgpa', label: 'CGPA' }, { key: 'action', label: 'Action' }]; }
  },
  async mounted() { this.students = await advisorService.getAssignedStudents(); }
};
</script>
