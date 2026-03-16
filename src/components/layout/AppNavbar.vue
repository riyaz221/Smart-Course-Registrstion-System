<template>
  <header class="navbar">
    <div>
      <h1>{{ title }}</h1>
      <p>{{ subtitle }}</p>
    </div>
    <div class="user-chip">
      <span class="role">{{ role.toUpperCase() }}</span>
      <strong>{{ userName }}</strong>
    </div>
  </header>
</template>

<script>
export default {
  name: 'AppNavbar',
  props: {
    title: { type: String, default: 'Smart Course Registration System' },
    subtitle: { type: String, default: 'University Academic Portal' },
    role: { type: String, default: '' },
    userName: { type: String, default: '' }
  }
};
</script>

<style scoped>
.navbar { display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; border-bottom: 1px solid var(--border); background: #fff; }
h1 { margin: 0; font-size: 18px; }
p { margin: 4px 0 0; font-size: 12px; color: var(--muted); }
.user-chip { display: flex; flex-direction: column; align-items: flex-end; font-size: 13px; }
.role { background: #e8f1ff; color: #0b4a9e; border-radius: 999px; padding: 2px 8px; font-size: 11px; font-weight: 700; margin-bottom: 3px; }
</style>
