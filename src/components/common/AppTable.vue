<template>
  <div class="table-wrap">
    <table>
      <thead><tr><th v-for="column in columns" :key="column.key">{{ column.label }}</th></tr></thead>
      <tbody>
        <tr v-for="(row, rowIndex) in rows" :key="rowIndex">
          <td v-for="column in columns" :key="column.key">
            <slot :name="`cell-${column.key}`" :row="row">{{ formatValue(column.key, row[column.key]) }}</slot>
          </td>
        </tr>
      </tbody>
    </table>
    <slot v-if="!rows.length" name="empty" />
  </div>
</template>

<script>
import { formatDisplayValue } from '../../utils/dateTime';

export default {
  name: 'AppTable',
  props: { columns: { type: Array, default: () => [] }, rows: { type: Array, default: () => [] } },
  methods: {
    formatValue(key, value) {
      return formatDisplayValue(key, value);
    }
  }
};
</script>

<style scoped>
.table-wrap { width: 100%; overflow-x: auto; }
table { width: 100%; border-collapse: collapse; min-width: 740px; }
th, td { text-align: left; padding: 10px; border-bottom: 1px solid #ebf1fb; font-size: 13px; }
th { color: #34567f; background: #f5f9ff; font-weight: 700; }
</style>
