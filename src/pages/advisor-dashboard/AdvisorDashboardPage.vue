<template>
  <section class="portal">
    <aside class="sidebar">
      <h2>Advisor Panel</h2>
      <nav class="menu">
        <button
          v-for="item in menu"
          :key="item.key"
          class="menu-item"
          :class="{ active: activeSection === item.key }"
          @click="handleMenu(item.key)"
        >
          {{ item.label }}
        </button>
      </nav>
    </aside>

    <main class="content">
      <template v-if="activeSection === 'dashboard'">
        <h1>Advisor Dashboard</h1>
        <div class="cards">
          <article class="card"><h3>Total Assigned Students</h3><p>86</p></article>
          <article class="card"><h3>Pending Requests</h3><p>12</p></article>
          <article class="card"><h3>Approved Today</h3><p>7</p></article>
          <article class="card"><h3>Rejected Today</h3><p>2</p></article>
        </div>

        <div class="split">
          <section class="panel">
            <h2>Latest Student Requests</h2>
            <ul>
              <li>Add Request: CSE423 by 202301001</li>
              <li>Drop Request: CSE215 by 202301020</li>
              <li>Add Request: CSE499 by 202301118</li>
            </ul>
          </section>
          <section class="panel">
            <h2>Recent Feedback Given</h2>
            <ul>
              <li>Prerequisite required for CSE423.</li>
              <li>Approved drop due to clash.</li>
              <li>Suggest taking 15 credits maximum.</li>
            </ul>
          </section>
        </div>
      </template>

      <section v-else class="panel">
        <h2>{{ sectionTitle }}</h2>
        <p>{{ sectionText }}</p>
      </section>
    </main>
  </section>
</template>

<script>
export default {
  name: 'AdvisorDashboardPage',
  emits: ['logout'],
  data() {
    return {
      activeSection: 'dashboard',
      menu: [
        { key: 'dashboard', label: 'Dashboard' },
        { key: 'assignedStudents', label: 'Assigned Students' },
        { key: 'pendingRequests', label: 'Pending Requests' },
        { key: 'approvedRequests', label: 'Approved Requests' },
        { key: 'rejectedRequests', label: 'Rejected Requests' },
        { key: 'feedback', label: 'Comments / Feedback' },
        { key: 'profile', label: 'Profile' },
        { key: 'logout', label: 'Logout' }
      ],
      sections: {
        assignedStudents: 'Advisor can view all assigned students and current status.',
        pendingRequests: 'Review add/drop requests and take action.',
        approvedRequests: 'List of approved requests with dates and notes.',
        rejectedRequests: 'List of rejected requests with reasons.',
        feedback: 'Advisor comments and feedback history for students.',
        profile: 'Advisor account and profile settings.'
      }
    }
  },
  computed: {
    sectionTitle() {
      const item = this.menu.find((entry) => entry.key === this.activeSection)
      return item ? item.label : 'Section'
    },
    sectionText() {
      return this.sections[this.activeSection] || 'Section content goes here.'
    }
  },
  methods: {
    handleMenu(key) {
      if (key === 'logout') {
        this.$emit('logout')
        return
      }
      this.activeSection = key
    }
  }
}
</script>

<style scoped>
.portal {
  display: grid;
  grid-template-columns: 260px 1fr;
  border: 1px solid #d8e2ef;
  border-radius: 12px;
  overflow: hidden;
  background: #f5f8fc;
}

.sidebar {
  background: #10254f;
  color: #fff;
  padding: 20px 12px;
}

.menu {
  display: grid;
  gap: 8px;
  margin-top: 12px;
}

.menu-item {
  text-align: left;
  background: transparent;
  color: #dbe7ff;
  border: 1px solid transparent;
  border-radius: 8px;
  padding: 10px 12px;
  cursor: pointer;
  font-weight: 600;
}

.menu-item:hover {
  background: #1c3975;
}

.menu-item.active {
  background: #2a4b96;
  color: #fff;
}

.content {
  padding: 20px;
}

h1 {
  margin-top: 0;
}

.cards {
  display: grid;
  grid-template-columns: repeat(4, minmax(150px, 1fr));
  gap: 12px;
}

.card {
  background: #ffffff;
  border: 1px solid #d8e2ef;
  border-radius: 10px;
  padding: 12px;
}

.card h3 {
  margin: 0;
  font-size: 16px;
}

.card p {
  margin: 8px 0 0;
  font-size: 26px;
  font-weight: 700;
  color: #1e3a69;
}

.split {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin-top: 12px;
}

.panel {
  background: #fff;
  border: 1px solid #d8e2ef;
  border-radius: 10px;
  padding: 14px;
}

ul {
  margin: 0;
  padding-left: 18px;
}

@media (max-width: 900px) {
  .portal {
    grid-template-columns: 1fr;
  }

  .cards {
    grid-template-columns: repeat(2, minmax(150px, 1fr));
  }

  .split {
    grid-template-columns: 1fr;
  }
}
</style>
