<template>
  <section class="stack">
    <h2 class="page-title">Notifications</h2>
    <div style="display:flex; gap:10px;">
      <AppButton variant="secondary" @click="markAllRead">Mark as Read</AppButton>
      <AppButton variant="danger" @click="clearAll">Clear All</AppButton>
    </div>
    <AppCard title="Notification List">
      <div class="stack">
        <AppCard v-for="item in notifications" :key="item.notification_id">
          <h4 style="margin:0 0 4px;">{{ item.title }}</h4>
          <p style="margin:0 0 8px;">{{ item.message }}</p>
          <small>{{ item.created_at }}</small>
        </AppCard>
      </div>
      <EmptyState v-if="!notifications.length" title="No Notifications" message="Notification list is empty." />
    </AppCard>
  </section>
</template>

<script>
import AppButton from '../../components/common/AppButton.vue';
import AppCard from '../../components/common/AppCard.vue';
import EmptyState from '../../components/common/EmptyState.vue';
import { studentService } from '../../services/studentService';

export default {
  name: 'StudentNotificationsView',
  components: { AppButton, AppCard, EmptyState },
  data() { return { notifications: [] }; },
  async mounted() { this.notifications = await studentService.getNotifications(); },
  methods: {
    async markAllRead() {
      this.notifications = await studentService.markNotificationsRead();
    },
    async clearAll() {
      this.notifications = await studentService.clearNotifications();
    }
  }
};
</script>
