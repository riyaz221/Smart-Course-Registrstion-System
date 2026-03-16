<template>
  <section class="portal">
    <aside class="sidebar">
      <h2>MU Portal</h2>
      <nav class="menu">
        <button
          v-for="item in menu"
          :key="item.key"
          class="menu-item"
          :class="{ active: activeSection === item.key }"
          @click="handleMenuClick(item.key)"
        >
          {{ item.label }}
        </button>
      </nav>
    </aside>

    <main class="content">
      <template v-if="activeSection === 'dashboard'">
        <h1>Student Dashboard</h1>
        <div class="cards">
          <article class="card">
            <h3>Total Registered Courses</h3>
            <p>6</p>
          </article>
          <article class="card">
            <h3>Total Credits</h3>
            <p>18</p>
          </article>
          <article class="card">
            <h3>Pending Requests</h3>
            <p>2</p>
          </article>
          <article class="card">
            <h3>Approved Requests</h3>
            <p>5</p>
          </article>
        </div>

        <div class="split">
          <section class="panel">
            <h2>Today's Class Schedule</h2>
            <ul>
              <li>CSE331 - 10:00 AM - Room 510</li>
              <li>CSE423 - 12:00 PM - Room 707</li>
            </ul>
          </section>
          <section class="panel">
            <h2>Recent Notifications</h2>
            <ul>
              <li>Course add request approved.</li>
              <li>Add/drop deadline is March 15.</li>
              <li>Section seat update available.</li>
              <li>Advisor comment added.</li>
              <li>New routine published.</li>
            </ul>
          </section>
        </div>

        <section class="panel">
          <h2>Recent Registration Requests</h2>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Type</th>
                  <th>Course</th>
                  <th>Date</th>
                  <th>Status</th>
                  <th>Advisor Comment</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Add</td>
                  <td>CSE423</td>
                  <td>2026-03-07</td>
                  <td>Pending</td>
                  <td>Checking prerequisite</td>
                </tr>
                <tr>
                  <td>Drop</td>
                  <td>CSE215</td>
                  <td>2026-03-05</td>
                  <td>Approved</td>
                  <td>Approved for schedule clash</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </template>

      <section v-else-if="activeSection === 'availableCourses'" class="panel courses-panel">
        <h2>Available Courses</h2>
        <p class="courses-subtitle">
          View all open course sections for the running semester. Students can check course details,
          available seats, instructor, class schedule, and submit an add course request.
        </p>

        <div class="filters">
          <div class="filter-item">
            <label>Search by Course Code or Course Title</label>
            <input v-model.trim="searchQuery" type="text" placeholder="Search by Course Code or Course Title" />
          </div>
          <div class="filter-item">
            <label>Filter by Semester</label>
            <select v-model="selectedSemester">
              <option value="">All</option>
              <option v-for="semester in semesterOptions" :key="semester" :value="semester">{{ semester }}</option>
            </select>
          </div>
          <div class="filter-item">
            <label>Filter by Day</label>
            <select v-model="selectedDay">
              <option value="">All</option>
              <option v-for="day in dayOptions" :key="day" :value="day">{{ day }}</option>
            </select>
          </div>
          <div class="filter-item">
            <label>Filter by Section</label>
            <select v-model="selectedSection">
              <option value="">All</option>
              <option v-for="section in sectionOptions" :key="section" :value="section">{{ section }}</option>
            </select>
          </div>
          <div class="filter-actions">
            <button type="button" @click="searchCourses">Search</button>
            <button type="button" class="reset-btn" @click="resetCourseFilters">Reset</button>
          </div>
        </div>

        <div v-if="filteredCourses.length > 0" class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Course Code</th>
                <th>Course Title</th>
                <th>Credit</th>
                <th>Section</th>
                <th>Instructor</th>
                <th>Day</th>
                <th>Time</th>
                <th>Room</th>
                <th>Seat Limit</th>
                <th>Seat Taken</th>
                <th>Available Seat</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="course in filteredCourses" :key="course.courseCode + course.section">
                <td>{{ course.courseCode }}</td>
                <td>{{ course.courseTitle }}</td>
                <td>{{ course.credit.toFixed(1) }}</td>
                <td>{{ course.section }}</td>
                <td>{{ course.instructor }}</td>
                <td>{{ course.day }}</td>
                <td>{{ course.time }}</td>
                <td>{{ course.room }}</td>
                <td>{{ course.seatLimit }}</td>
                <td>{{ course.seatTaken }}</td>
                <td>{{ course.availableSeat }}</td>
                <td>
                  <button
                    type="button"
                    class="action-btn"
                    :disabled="actionText(course) !== 'Add'"
                  >
                    {{ actionText(course) }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="empty-courses">No available courses found for the selected filter.</p>
      </section>

      <section v-else-if="activeSection === 'profile'" class="panel profile-panel">
        <h2>Student Profile</h2>
        <div class="profile-card">
          <div class="profile-left">
            <div class="avatar-wrap">
              <img :src="profileImageUrl" alt="Student profile photo" class="avatar" />
            </div>
            <label class="upload-btn">
              Upload Picture
              <input type="file" accept="image/*" @change="onProfileImageChange" />
            </label>
          </div>

          <div class="profile-info">
            <h3>ASRAT JAHAN MOHUA</h3>
            <p>Student ID: 2305101968</p>
            <p>Phone: 01321074545</p>
            <p>Email: mohua2305101968@diu.edu.bd</p>
            <p>Department: CSE</p>
            <p>Semester: Spring 2026</p>
            <p>Advisor: Dr. Rahman</p>
            <p>CGPA: 3.68</p>
            <p>Max Credit Limit: 21</p>
            <div class="profile-actions">
              <button type="button">Edit Profile</button>
              <button type="button">Change Password</button>
            </div>
          </div>

          <div class="status-chip">Active</div>
        </div>
      </section>

      <section v-else class="panel">
        <h2>{{ sectionTitle }}</h2>
        <div class="text-block">{{ sectionDescription }}</div>
      </section>
    </main>
  </section>
</template>

<script>
export default {
  name: 'StudentDashboardPage',
  emits: ['logout'],
  data() {
    return {
      activeSection: 'dashboard',
      menu: [
        { key: 'dashboard', label: 'Dashboard' },
        { key: 'profile', label: 'My Profile' },
        { key: 'availableCourses', label: 'Available Courses' },
        { key: 'addCourse', label: 'Add Course' },
        { key: 'dropCourse', label: 'Drop Course' },
        { key: 'registeredCourses', label: 'My Registered Courses' },
        { key: 'classSchedule', label: 'Class Schedule' },
        { key: 'registrationRequests', label: 'Registration Requests' },
        { key: 'notifications', label: 'Notifications' },
        { key: 'logout', label: 'Logout' }
      ],
      sectionCopy: {
        addCourse: 'Selected course list, total selected credits, credit limit warning, time clash warning, prerequisite warning, Submit Add Request, Clear Selection.',
        dropCourse: 'Registered course list, drop button and deadline warning before submission.',
        registeredCourses: 'Final approved courses list with code, title, credit, section, instructor, schedule and total credits.',
        classSchedule: 'Weekly class routine in table/card format with time slot, course, room and instructor.',
        registrationRequests: 'Add/drop request history with type, course, request date, status and advisor comment.',
        notifications: 'List of course approvals, rejections, seat full warnings and deadline reminders.'
      },
      profileImageUrl: 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="190" height="210"><rect width="100%" height="100%" fill="%23e4ebf5"/><text x="50%" y="50%" text-anchor="middle" fill="%23506b90" font-size="18" font-family="Arial" dy=".3em">Profile Photo</text></svg>',
      searchQuery: '',
      selectedSemester: '',
      selectedDay: '',
      selectedSection: '',
      availableCourses: [
        {
          courseCode: 'CSE102',
          courseTitle: 'Data Structures',
          credit: 3.0,
          section: 'A',
          instructor: 'Dr. Hasan',
          day: 'Sunday',
          time: '09:00 AM - 10:30 AM',
          room: 'Room-401',
          seatLimit: 40,
          seatTaken: 10,
          availableSeat: 30,
          semester: 'Spring 2026',
          alreadyAdded: false
        },
        {
          courseCode: 'CSE103',
          courseTitle: 'Database Systems',
          credit: 3.0,
          section: 'A',
          instructor: 'Dr. Karim',
          day: 'Monday',
          time: '10:00 AM - 11:30 AM',
          room: 'Room-402',
          seatLimit: 35,
          seatTaken: 12,
          availableSeat: 23,
          semester: 'Spring 2026',
          alreadyAdded: false
        },
        {
          courseCode: 'CSE104',
          courseTitle: 'Object Oriented Programming',
          credit: 3.0,
          section: 'A',
          instructor: 'Ms. Sultana',
          day: 'Tuesday',
          time: '11:00 AM - 12:30 PM',
          room: 'Room-403',
          seatLimit: 30,
          seatTaken: 15,
          availableSeat: 15,
          semester: 'Spring 2026',
          alreadyAdded: false
        },
        {
          courseCode: 'CSE105',
          courseTitle: 'Web Engineering',
          credit: 3.0,
          section: 'A',
          instructor: 'Mr. Hossain',
          day: 'Wednesday',
          time: '09:00 AM - 10:30 AM',
          room: 'Room-404',
          seatLimit: 25,
          seatTaken: 20,
          availableSeat: 5,
          semester: 'Spring 2026',
          alreadyAdded: false
        }
      ]
    }
  },
  computed: {
    sectionTitle() {
      const item = this.menu.find((entry) => entry.key === this.activeSection)
      return item ? item.label : 'Section'
    },
    sectionDescription() {
      return this.sectionCopy[this.activeSection] || 'Content will be shown here.'
    },
    semesterOptions() {
      return [...new Set(this.availableCourses.map((course) => course.semester))]
    },
    dayOptions() {
      return [...new Set(this.availableCourses.map((course) => course.day))]
    },
    sectionOptions() {
      return [...new Set(this.availableCourses.map((course) => course.section))]
    },
    filteredCourses() {
      const query = this.searchQuery.toLowerCase()
      return this.availableCourses.filter((course) => {
        const matchQuery =
          !query ||
          course.courseCode.toLowerCase().includes(query) ||
          course.courseTitle.toLowerCase().includes(query)
        const matchSemester = !this.selectedSemester || course.semester === this.selectedSemester
        const matchDay = !this.selectedDay || course.day === this.selectedDay
        const matchSection = !this.selectedSection || course.section === this.selectedSection
        return matchQuery && matchSemester && matchDay && matchSection
      })
    }
  },
  methods: {
    handleMenuClick(key) {
      if (key === 'logout') {
        this.$emit('logout')
        return
      }
      this.activeSection = key
    },
    searchCourses() {
      // Filtering is reactive through computed property; button is kept for UI parity.
    },
    resetCourseFilters() {
      this.searchQuery = ''
      this.selectedSemester = ''
      this.selectedDay = ''
      this.selectedSection = ''
    },
    actionText(course) {
      if (course.alreadyAdded) {
        return 'Already Added'
      }
      if (course.availableSeat <= 0) {
        return 'Seat Full'
      }
      return 'Add'
    },
    onProfileImageChange(event) {
      const file = event.target.files && event.target.files[0]
      if (!file) {
        return
      }
      this.profileImageUrl = URL.createObjectURL(file)
    }
  }
}
</script>

<style scoped>
.portal {
  display: grid;
  grid-template-columns: 280px 1fr;
  border: 1px solid #d8e2ef;
  border-radius: 14px;
  overflow: hidden;
  background: #f5f8fc;
}

.sidebar {
  background: #0f224d;
  color: #fff;
  padding: 20px 12px;
}

.sidebar h2 {
  margin: 0 0 14px;
  padding: 0 10px;
}

.menu {
  display: grid;
  gap: 8px;
}

.menu-item {
  padding: 10px 12px;
  text-align: left;
  background: transparent;
  border: 1px solid transparent;
  border-radius: 8px;
  color: #dce6ff;
  cursor: pointer;
  font-weight: 600;
}

.menu-item:hover {
  background: #1b3675;
}

.menu-item.active {
  background: #2a4b96;
  color: #fff;
}

.content {
  padding: 22px;
}

h1 {
  margin: 0 0 14px;
}

.cards {
  display: grid;
  grid-template-columns: repeat(4, minmax(160px, 1fr));
  gap: 12px;
}

.card {
  background: #3340b0;
  color: #fff;
  border-radius: 12px;
  border: 1px solid #2f3b9f;
}

.card h3 {
  margin: 0;
  padding: 14px 12px;
  font-size: 18px;
  text-align: center;
}

.card p {
  margin: 0;
  padding: 14px 12px;
  border-top: 1px solid rgba(255, 255, 255, 0.35);
  text-align: center;
  font-size: 28px;
  font-weight: 700;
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
  border-radius: 12px;
  padding: 14px;
}

.panel h2 {
  margin: 0 0 10px;
}

ul {
  margin: 0;
  padding-left: 18px;
}

li {
  margin-bottom: 8px;
}

.table-wrap {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  text-align: left;
  padding: 10px;
  border-bottom: 1px solid #e6ebf2;
}

.text-block {
  line-height: 1.6;
  color: #304665;
}

.courses-panel h2 {
  margin-bottom: 6px;
}

.courses-subtitle {
  margin: 0 0 12px;
  color: #4a6284;
}

.filters {
  display: grid;
  grid-template-columns: repeat(4, minmax(150px, 1fr));
  gap: 10px;
  margin-bottom: 12px;
}

.filter-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.filter-item label {
  font-size: 13px;
  color: #344d71;
  font-weight: 600;
}

.filter-item input,
.filter-item select {
  border: 1px solid #cad7e8;
  border-radius: 8px;
  padding: 9px 10px;
}

.filter-actions {
  display: flex;
  align-items: flex-end;
  gap: 8px;
}

.filter-actions button {
  padding: 9px 14px;
  border-radius: 8px;
  border: 1px solid #2a4b96;
  background: #2a4b96;
  color: #fff;
  cursor: pointer;
  font-weight: 600;
}

.filter-actions .reset-btn {
  border-color: #cad7e8;
  background: #fff;
  color: #264067;
}

.action-btn {
  padding: 6px 10px;
  border: 1px solid #2a4b96;
  border-radius: 7px;
  background: #2a4b96;
  color: #fff;
  cursor: pointer;
}

.action-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.empty-courses {
  margin: 10px 0 2px;
  color: #607998;
}

.profile-panel h2 {
  margin-bottom: 14px;
}

.profile-card {
  background: #fff;
  border: 1px solid #d8e2ef;
  border-radius: 12px;
  padding: 16px;
  display: grid;
  grid-template-columns: 220px 1fr auto;
  gap: 16px;
  align-items: start;
}

.avatar-wrap {
  width: 190px;
  height: 210px;
  border-radius: 10px;
  overflow: hidden;
  border: 1px solid #d8e2ef;
}

.avatar {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.upload-btn {
  display: inline-block;
  margin-top: 10px;
  padding: 8px 12px;
  border: 1px solid #2a4b96;
  border-radius: 8px;
  color: #2a4b96;
  cursor: pointer;
  font-weight: 600;
}

.upload-btn input {
  display: none;
}

.profile-info h3 {
  margin: 0 0 10px;
  font-size: 36px;
  color: #1c2f53;
}

.profile-info p {
  margin: 0 0 8px;
  color: #516785;
  font-size: 24px;
}

.profile-actions {
  margin-top: 12px;
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.profile-actions button {
  padding: 8px 12px;
  border: 1px solid #c8d5e8;
  background: #f3f7ff;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
}

.profile-actions button:hover {
  background: #e6efff;
}

.status-chip {
  background: #70c900;
  color: #fff;
  border-radius: 8px;
  padding: 6px 14px;
  font-weight: 700;
}

@media (max-width: 1100px) {
  .cards {
    grid-template-columns: repeat(2, minmax(160px, 1fr));
  }

  .split {
    grid-template-columns: 1fr;
  }

  .filters {
    grid-template-columns: repeat(2, minmax(150px, 1fr));
  }
}

@media (max-width: 850px) {
  .portal {
    grid-template-columns: 1fr;
  }

  .profile-card {
    grid-template-columns: 1fr;
  }

  .status-chip {
    width: fit-content;
  }
}

@media (max-width: 560px) {
  .cards {
    grid-template-columns: 1fr;
  }

  .filters {
    grid-template-columns: 1fr;
  }
}
</style>
