<template>
  <label class="input-wrap">
    <span v-if="label">{{ label }}</span>
    <input
      v-bind="$attrs"
      :type="type"
      :value="modelValue"
      :placeholder="placeholder"
      @input="$emit('update:modelValue', $event.target.value)"
    />
  </label>
</template>

<script>
export default {
  name: 'AppInput',
  inheritAttrs: false,
  props: {
    label: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    placeholder: { type: String, default: '' },
    type: { type: String, default: 'text' }
  }
};
</script>

<style scoped>
.input-wrap { display: flex; flex-direction: column; gap: 6px; font-size: 13px; color: var(--muted); }
input { border: 1px solid #c9d8ef; border-radius: 8px; height: 38px; padding: 0 10px; color: var(--text); background: #fff; }
input:focus { outline: 2px solid #a4c5f3; outline-offset: 1px; }
</style>
