<template>
  <div class="grid-4">
    <AppCard
      v-for="item in stats"
      :key="item.label"
      class="stat-lift"
      :class="{ 'stat-lift-disabled': !item.route }"
      @click="handleClick(item)"
    >
      <button type="button" class="stat-button" :disabled="!item.route">
        <strong>{{ item.label }}</strong>
        <h2>{{ item.value }}</h2>
      </button>
    </AppCard>
  </div>
</template>

<script>
import AppCard from '../common/AppCard.vue';

export default {
  name: 'AdvisorStatsCards',
  components: { AppCard },
  props: { stats: { type: Array, default: () => [] } },
  emits: ['select'],
  methods: {
    handleClick(item) {
      if (!item.route) {
        return;
      }
      this.$emit('select', item);
    }
  }
};
</script>

<style scoped>
.stat-button {
  width: 100%;
  border: 0;
  padding: 0;
  background: transparent;
  text-align: left;
  color: inherit;
  cursor: pointer;
}

.stat-button:disabled {
  cursor: default;
}

h2 { margin: 8px 0 0; color: var(--primary); }
.stat-lift {
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  cursor: pointer;
}
.stat-lift:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 24px rgba(18, 49, 88, 0.16);
}
.stat-lift:active {
  transform: translateY(-2px);
}

.stat-lift-disabled {
  cursor: default;
}
</style>
