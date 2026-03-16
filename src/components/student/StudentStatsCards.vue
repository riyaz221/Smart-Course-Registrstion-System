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
        <strong class="stat-title">{{ item.label }}</strong>
        <h2 class="stat-value">{{ item.value }}</h2>
        <div class="stat-details">
          <p v-for="(line, index) in item.details" :key="`${item.label}-${index}`">
            {{ line }}
          </p>
          <small v-if="item.more">...more</small>
        </div>
      </button>
    </AppCard>
  </div>
</template>

<script>
import AppCard from '../common/AppCard.vue';

export default {
  name: 'StudentStatsCards',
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

.stat-title {
  display: block;
}

.stat-value {
  margin: 8px 0 0;
  color: var(--primary);
  font-size: 40px;
  line-height: 1;
}

.stat-details {
  margin-top: 10px;
  min-height: 66px;
}

.stat-details p {
  margin: 0 0 4px;
  font-size: 12px;
  color: var(--muted);
  line-height: 1.35;
}

.stat-details small {
  font-size: 12px;
  color: #6f83a0;
}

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

@media (max-width: 1100px) {
  .stat-value {
    font-size: 34px;
  }
}

@media (max-width: 768px) {
  .stat-details {
    min-height: 0;
  }
}
</style>
