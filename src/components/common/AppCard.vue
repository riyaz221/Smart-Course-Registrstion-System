<template>
  <section class="card">
    <header v-if="title" class="card-header">
      <h3>{{ title }}</h3>
      <slot name="action" />
    </header>
    <div class="card-body"><slot /></div>
  </section>
</template>

<script>
export default {
  name: 'AppCard',
  props: { title: { type: String, default: '' } }
};
</script>

<style scoped>
.card { border: 1px solid var(--border); border-radius: 12px; background: var(--surface); box-shadow: 0 4px 18px rgba(22, 49, 83, 0.06); }
.card-header { display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; border-bottom: 1px solid #eaf0fa; }
.card-header h3 { margin: 0; font-size: 16px; }
.card-body { padding: 14px; }
</style>
