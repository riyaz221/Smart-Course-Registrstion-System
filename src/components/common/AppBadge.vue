<template><span class="badge" :class="`badge-${variant}`"><slot /></span></template>

<script>
export default {
  name: 'AppBadge',
  props: { variant: { type: String, default: 'default' } }
};
</script>

<style scoped>
.badge { display: inline-flex; align-items: center; font-size: 12px; font-weight: 700; padding: 4px 8px; border-radius: 999px; }
.badge-default { background: #eaf1fe; color: #1f4e90; }
.badge-success { background: #e6f6ed; color: #157646; }
.badge-warning { background: #fff2db; color: #9a6711; }
.badge-danger { background: #fde9e9; color: #a33434; }
</style>
