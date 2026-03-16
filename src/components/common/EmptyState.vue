<template>
  <div class="empty-state">
    <h4>{{ title }}</h4>
    <p>{{ message }}</p>
  </div>
</template>

<script>
export default {
  name: 'EmptyState',
  props: {
    title: { type: String, default: 'No Data Found' },
    message: { type: String, default: 'Nothing to display right now.' }
  }
};
</script>

<style scoped>
.empty-state { border: 1px dashed #b8cbe7; border-radius: 10px; padding: 18px; text-align: center; color: var(--muted); }
.empty-state h4 { margin: 0 0 6px; color: #365a86; }
.empty-state p { margin: 0; }
</style>
