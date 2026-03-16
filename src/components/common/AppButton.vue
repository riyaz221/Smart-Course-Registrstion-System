<template>
  <button :type="type" class="app-btn" :class="`btn-${variant}`" :disabled="disabled" @click="$emit('click', $event)">
    <slot />
  </button>
</template>

<script>
export default {
  name: 'AppButton',
  props: {
    variant: { type: String, default: 'primary' },
    disabled: { type: Boolean, default: false },
    type: { type: String, default: 'button' }
  }
};
</script>

<style scoped>
.app-btn { border: 0; border-radius: 8px; padding: 8px 12px; font-weight: 600; cursor: pointer; }
.btn-primary { background: var(--primary); color: #fff; }
.btn-secondary { background: #eaf2ff; color: #164278; }
.btn-danger { background: #c23d3d; color: #fff; }
.btn-success { background: #208654; color: #fff; }
.app-btn:disabled { opacity: 0.65; cursor: not-allowed; }
.app-btn {
  transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
  box-shadow: 0 1px 2px rgba(12, 37, 66, 0.14);
}

.app-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 16px rgba(12, 37, 66, 0.2);
  filter: brightness(1.02);
}

.app-btn:active:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 4px 10px rgba(12, 37, 66, 0.18);
}
</style>
