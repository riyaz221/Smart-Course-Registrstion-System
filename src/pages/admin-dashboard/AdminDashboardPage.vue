<template>
  <section class="portal">
    <aside class="sidebar">
      <h2>Admin Panel</h2>
      <nav class="menu">
        <button
          v-for="item in menu"
          :key="item.key"
          class="menu-item"
          :class="{ active: activeSection === item.key }"
          @click="onMenu(item.key)"
        >
          {{ item.label }}
        </button>
      </nav>
    </aside>

    <main class="content">
      <template v-if="activeSection === 'dashboard'">
        <h1>Admin Dashboard</h1>
        <div class="cards">
          <article class="card"><h3>Total Students</h3><p>2,540</p></article>
          <article class="card"><h3>Total Advisors</h3><p>110</p></article>
          <article class="card"><h3>Total Courses</h3><p>430</p></article>
          <article class="card"><h3>Total Registrations</h3><p>12,870</p></article>
        </div>
        <div class="split">
          <section class="panel">
            <h2>Recent Registrations</h2>
            <p>Latest registration activities are listed here.</p>
          </section>
          <section class="panel">
            <h2>Course Wise Registration Count</h2>
            <p>Course based enrollment overview chart section.</p>
          </section>
        </div>
        <section class="panel">
          <h2>Pending Requests Overview</h2>
          <p>Pending add/drop and approval queue summary appears here.</p>
        </section>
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
  name: 'AdminDashboardPage',
  emits: ['logout'],
  data() {
    return {
      activeSection: 'dashboard',
      menu: [
        { key: 'dashboard', label: 'Dashboard' },
        { key: 'manageStudents', label: 'Manage Students' },
        { key: 'manageAdvisors', label: 'Manage Advisors' },
        { key: 'manageCourses', label: 'Manage Courses' },
        { key: 'manageSections', label: 'Manage Sections' },
        { key: 'manageDepartments', label: 'Manage Departments' },
        { key: 'manageSemesters', label: 'Manage Semesters' },
        { key: 'seatManagement', label: 'Seat Management' },
        { key: 'registrationReports', label: 'Registration Reports' },
        { key: 'notifications', label: 'Notifications' },
        { key: 'profile', label: 'Profile' },
        { key: 'logout', label: 'Logout' }
      ],
      sections: {
        manageStudents: 'Student list, add/edit/delete student and assign advisor.',
        manageAdvisors: 'Advisor list and advisor account management.',
        manageCourses: 'Add/edit/delete course and set prerequisites.',
        manageSections: 'Create section, assign instructor, room and schedule.',
        manageDepartments: 'Department setup and update controls.',
        manageSemesters: 'Semester setup with deadlines and running term.',
        seatManagement: 'Seat limit configuration and open/close sections.',
        registrationReports: 'Course-wise, student-wise and semester reports.',
        notifications: 'Send notice, system message and announcements.',
        profile: 'Admin profile and account settings.'
      }
    }
  },
  computed: {
    sectionTitle() {
      const item = this.menu.find((entry) => entry.key === this.activeSection)
      return item ? item.label : 'Section'
    },
    sectionText() {
      return this.sections[this.activeSection] || 'Section details.'
    }
  },
  methods: {
    onMenu(key) {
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
  grid-template-columns: 280px 1fr;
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
  margin-top: 12px;
  background: #fff;
  border: 1px solid #d8e2ef;
  border-radius: 10px;
  padding: 14px;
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
