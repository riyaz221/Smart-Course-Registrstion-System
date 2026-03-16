<template>
  <section class="stack">
    <h2 class="page-title">Advisor Profile</h2>
    <AppCard title="Advisor Information">
      <AppTable :columns="columns" :rows="rows" />
    </AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppTable from '../../components/common/AppTable.vue';
import { advisorService } from '../../services/advisorService';

export default {
  name: 'AdvisorProfileView',
  components: { AppCard, AppTable },
  data() { return { profile: {} }; },
  computed: {
    columns() { return [{ key: 'field', label: 'Field' }, { key: 'value', label: 'Value' }]; },
    rows() { return Object.keys(this.profile).map((field) => ({ field, value: this.profile[field] })); }
  },
  async mounted() { this.profile = await advisorService.getProfile(); }
};
</script>
