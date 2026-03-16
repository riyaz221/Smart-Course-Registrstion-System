<template>
  <aside class="sidebar">
    <h2>{{ panelTitle }}</h2>
    <nav>
      <router-link v-for="item in items" :key="item.path" class="nav-item" :to="item.path">{{ item.label }}</router-link>
      <button class="logout" @click="$emit('logout')">Logout</button>
    </nav>
  </aside>
</template>

<script>
export default {
  name: 'AppSidebar',
  props: { panelTitle: { type: String, default: '' }, items: { type: Array, default: () => [] } }
};
</script>

<style scoped>
.sidebar { width: 255px; background: linear-gradient(180deg, #0e4f9f 0%, #0a3f83 100%); color: #fff; padding: 14px; min-height: 100vh; position: sticky; top: 0; }
h2 { margin: 8px 0 16px; font-size: 16px; }
nav { display: flex; flex-direction: column; gap: 6px; }
.nav-item, .logout { width: 100%; text-align: left; border: 0; border-radius: 8px; background: transparent; color: #e9f2ff; padding: 9px 10px; font-size: 13px; cursor: pointer; }
.nav-item.router-link-active, .nav-item:hover, .logout:hover { background: rgba(255, 255, 255, 0.18); }
.nav-item,
.logout {
  transition: transform 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
}

.nav-item:hover,
.logout:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 14px rgba(2, 20, 47, 0.22);
}

.nav-item:active,
.logout:active {
  transform: translateY(-1px);
}
@media (max-width: 920px) { .sidebar { width: 100%; min-height: auto; position: static; } }
</style>
