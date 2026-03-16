<template>
  <section class="stack">
    <h2 class="page-title">Seat Management</h2>
    <AppCard>
      <AppTable :columns="columns" :rows="seats">
        <template #cell-status="{ row }"><AppBadge :variant="row.status === 'open' ? 'success' : 'danger'">{{ row.status }}</AppBadge></template>
        <template #cell-action><AppButton variant="secondary">Update</AppButton></template>
      </AppTable>
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import AppBadge from '../../components/common/AppBadge.vue';
import AppButton from '../../components/common/AppButton.vue';
import { adminService } from '../../services/adminService';

export default {
  name: 'AdminSeatManagementView',
  components: { AppCard, AppTable, AppBadge, AppButton },
  data() { return { seats: [] }; },
  computed: { columns() { return [{ key: 'course_code', label: 'Course Code' }, { key: 'course_title', label: 'Course Title' }, { key: 'section_name', label: 'Section' }, { key: 'seat_limit', label: 'Seat Limit' }, { key: 'seat_taken', label: 'Seat Taken' }, { key: 'available_seat', label: 'Available Seat' }, { key: 'status', label: 'Status' }, { key: 'action', label: 'Action' }]; } },
  async mounted() { this.seats = await adminService.getSeatManagement(); }
};
</script>
