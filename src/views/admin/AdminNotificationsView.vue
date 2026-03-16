<template>
  <section class="stack">
    <h2 class="page-title">Admin Notifications</h2>
    <p v-if="messageText" class="status-text">{{ messageText }}</p>
    <p v-if="errorText" class="status-text error-text">{{ errorText }}</p>
    <AppCard title="Publish Notification">
      <div class="stack">
        <AppInput v-model="title" label="Title" placeholder="Notification title" />
        <AppInput v-model="message" label="Message" placeholder="Notification message" />
        <AppButton @click="publish">Publish</AppButton>
      </div>
    </AppCard>
    <AppCard title="Notification History"><AppTable :columns="columns" :rows="notifications" /></AppCard>
  </section>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppInput from '../../components/common/AppInput.vue';
import AppButton from '../../components/common/AppButton.vue';
import AppTable from '../../components/common/AppTable.vue';
import { adminService } from '../../services/adminService';

export default {
  name: 'AdminNotificationsView',
  components: { AppCard, AppInput, AppButton, AppTable },
  data() { return { title: '', message: '', notifications: [], messageText: '', errorText: '' }; },
  computed: { columns() { return [{ key: 'notification_id', label: 'ID' }, { key: 'title', label: 'Title' }, { key: 'message', label: 'Message' }, { key: 'created_at', label: 'Created At' }]; } },
  async mounted() { this.notifications = await adminService.getNotifications(); },
  methods: {
    async publish() {
      this.messageText = '';
      this.errorText = '';
      if (!this.title || !this.message) return;
      try {
        await adminService.createNotification({ title: this.title, message: this.message });
        this.notifications = await adminService.getNotifications();
        this.messageText = 'Notification published successfully.';
        this.title = '';
        this.message = '';
      } catch (error) {
        this.errorText = error.message || 'Failed to publish notification.';
      }
    }
  }
};
</script>

<style scoped>
.status-text { margin: 0; font-size: 13px; color: var(--muted); }
.error-text { color: var(--danger); }
</style>
