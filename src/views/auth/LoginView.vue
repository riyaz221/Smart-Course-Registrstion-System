<template>
  <div class="login-page">
    <AppCard :title="cardTitle" class="login-card">
      <div class="stack">
        <div class="mode-switch">
          <button type="button" class="mode-chip" :class="{ active: mode === 'login' }" @click="switchMode('login')">Login</button>
          <button type="button" class="mode-chip" :class="{ active: mode === 'student' }" @click="switchMode('student')">Student Register</button>
          <button type="button" class="mode-chip" :class="{ active: mode === 'advisor' }" @click="switchMode('advisor')">Advisor Register</button>
        </div>

        <form v-if="mode === 'login'" class="stack" autocomplete="on" @submit.prevent="submitAction">
          <AppInput
            v-model="loginForm.email"
            label="Email"
            placeholder="Enter email"
            name="email"
            autocomplete="username email"
          />
          <AppInput
            v-model="loginForm.password"
            label="Password"
            type="password"
            placeholder="Enter password"
            name="password"
            autocomplete="current-password"
          />
          <label class="remember-option">
            <input v-model="rememberEmail" type="checkbox" />
            <span>Remember email on this device</span>
          </label>
          <AppButton :disabled="loading" type="submit">Login</AppButton>
        </form>

        <form v-else class="stack" @submit.prevent="submitAction">
          <AppInput v-model="registerForm.full_name" label="Full Name" placeholder="Enter full name" />
          <AppInput v-model="registerForm.email" label="Email" placeholder="Enter email" />
          <AppInput v-model="registerForm.password" label="Password" type="password" placeholder="Enter password" />
          <AppInput v-model="registerForm.phone" label="Phone" placeholder="Enter phone number" />
          <label class="field">
            <span>Department</span>
            <select v-model="registerForm.department_id">
              <option value="">Select department</option>
              <option v-for="department in departments" :key="department.department_id" :value="department.department_id">
                {{ department.department_name }}
              </option>
            </select>
          </label>

          <template v-if="mode === 'student'">
            <AppInput v-model="registerForm.student_id_no" label="Student ID" placeholder="Enter student ID" />
            <label class="field">
              <span>Academic Semester</span>
              <select v-model="registerForm.academic_level">
                <option value="">Select academic semester</option>
                <option v-for="level in academicLevels" :key="level" :value="level">
                  {{ level }}
                </option>
              </select>
            </label>
            <div v-if="previousCompletedCourses.length" class="note">
              Previous planned completed courses for {{ registerForm.academic_level }}:
              {{ previousCompletedCourses.join(', ') }}
            </div>
            <label class="field">
              <span>Advisor</span>
              <select v-model="registerForm.advisor_id">
                <option value="">Select advisor</option>
                <option v-for="advisor in filteredAdvisors" :key="advisor.advisor_id" :value="advisor.advisor_id">
                  {{ advisor.full_name }}
                </option>
              </select>
            </label>
          </template>

          <template v-else>
            <AppInput v-model="registerForm.designation" label="Designation" placeholder="Lecturer / Assistant Professor" />
          </template>
          <AppButton :disabled="loading" type="submit">{{ submitLabel }}</AppButton>
        </form>

        <p v-if="error" class="error">{{ error }}</p>
        <p v-if="message" class="success">{{ message }}</p>
        <div class="demo note">
          Demo accounts: admin@scrs.com, advisor@scrs.com, student@scrs.com. Password: 123456
        </div>
      </div>
    </AppCard>
  </div>
</template>

<script>
import AppCard from '../../components/common/AppCard.vue';
import AppInput from '../../components/common/AppInput.vue';
import AppButton from '../../components/common/AppButton.vue';
import { api } from '../../services/api';

const FALLBACK_DEPARTMENTS = [
  { department_id: 1, department_name: 'Computer Science and Engineering', department_code: 'CSE' },
  { department_id: 2, department_name: 'Software Engineering', department_code: 'SWE' },
  { department_id: 3, department_name: 'Data Science', department_code: 'DS' },
  { department_id: 4, department_name: 'Electrical and Electronic Engineering', department_code: 'EEE' },
  { department_id: 5, department_name: 'Electronic and Telecommunication Engineering', department_code: 'ETE' }
];

const FALLBACK_LEVELS = ['1.1', '1.2', '1.3', '2.1', '2.2', '2.3', '3.1', '3.2', '3.3', '4.1', '4.2', '4.3'];

const FALLBACK_ADVISORS = [
  { advisor_id: 1, full_name: 'Dr. Farhana Rahman', department_id: 1, department_name: 'Computer Science and Engineering' }
];

export default {
  name: 'LoginView',
  components: { AppCard, AppInput, AppButton },
  data() {
    return {
      mode: 'login',
      loginForm: { email: '', password: '' },
      registerForm: {
        full_name: '',
        email: '',
        password: '',
        phone: '',
        department_id: '',
        student_id_no: '',
        academic_level: '1.1',
        advisor_id: '',
        designation: ''
      },
      departments: [],
      advisors: [],
      academicLevels: [],
      academicPlan: {},
      error: '',
      message: '',
      loading: false,
      rememberEmail: true
    };
  },
  computed: {
    cardTitle() {
      if (this.mode === 'student') return 'Student Registration';
      if (this.mode === 'advisor') return 'Advisor Registration';
      return 'Smart Course Registration System Login';
    },
    submitLabel() {
      if (this.mode === 'student') return 'Register Student';
      if (this.mode === 'advisor') return 'Register Advisor';
      return 'Login';
    },
    filteredAdvisors() {
      if (!this.registerForm.department_id) {
        return this.advisors;
      }
      return this.advisors.filter((advisor) => Number(advisor.department_id) === Number(this.registerForm.department_id));
    },
    previousCompletedCourses() {
      const department = this.departments.find((item) => Number(item.department_id) === Number(this.registerForm.department_id));
      const departmentCode = department?.department_code;
      const levels = this.academicLevels || [];
      const targetIndex = levels.indexOf(this.registerForm.academic_level);
      if (!departmentCode || targetIndex <= 0) {
        return [];
      }

      const plan = this.academicPlan?.[departmentCode] || {};
      const completed = [];
      for (let index = 0; index < targetIndex; index += 1) {
        completed.push(...(plan[levels[index]] || []));
      }
      return completed;
    }
  },
  async mounted() {
    const savedEmail = localStorage.getItem('scrs_saved_login_email');
    if (savedEmail) {
      this.loginForm.email = savedEmail;
    }
    try {
      const options = await api.get('/auth/registration-options');
      this.departments = options.departments || [];
      this.advisors = options.advisors || [];
      this.academicLevels = options.academic_levels || [];
      this.academicPlan = options.academic_plan || {};
      this.applyFallbackRegistrationOptions();
    } catch (error) {
      this.applyFallbackRegistrationOptions();
      this.error = error.message || 'Failed to load registration options. Fallback options loaded.';
    }
  },
  methods: {
    applyFallbackRegistrationOptions() {
      if (!this.departments.length) {
        this.departments = FALLBACK_DEPARTMENTS;
      }
      if (!this.academicLevels.length) {
        this.academicLevels = FALLBACK_LEVELS;
      }
      if (!this.advisors.length) {
        this.advisors = FALLBACK_ADVISORS;
      }
    },
    switchMode(mode) {
      this.mode = mode;
      this.error = '';
      this.message = '';
    },
    async submitAction() {
      if (this.mode === 'login') {
        await this.login();
        return;
      }
      await this.register();
    },
    async login() {
      this.error = '';
      this.message = '';
      this.loading = true;
      try {
        const email = this.loginForm.email.trim();
        if (!email.includes('@')) {
          throw new Error('Please enter a registered email address to log in.');
        }

        const user = await api.post('/auth/login', {
          email,
          password: this.loginForm.password
        });
        if (this.rememberEmail) {
          localStorage.setItem('scrs_saved_login_email', email);
        } else {
          localStorage.removeItem('scrs_saved_login_email');
        }
        sessionStorage.removeItem('scrs_selected_add_sections');
        localStorage.setItem('scrs_role', user.role);
        localStorage.setItem('scrs_user_id', String(user.user_id));
        localStorage.setItem('scrs_user_name', user.full_name);
        this.$router.push(`/${user.role}/dashboard`);
      } catch (error) {
        this.error = error.message || 'Login failed.';
      } finally {
        this.loading = false;
      }
    },
    async register() {
      this.error = '';
      this.message = '';
      this.loading = true;
      try {
        if (this.mode === 'student' && !this.registerForm.academic_level) {
          throw new Error('Please select an academic semester.');
        }
        const endpoint = this.mode === 'student' ? '/auth/register/student' : '/auth/register/advisor';
        const payload = {
          ...this.registerForm,
          department_id: Number(this.registerForm.department_id),
          advisor_id: this.registerForm.advisor_id ? Number(this.registerForm.advisor_id) : null
        };
        await api.post(endpoint, payload);
        const registeredEmail = this.registerForm.email.trim();
        const registeredPassword = this.registerForm.password;
        this.message = `${this.mode === 'student' ? 'Student' : 'Advisor'} registration successful. You can log in now.`;
        this.registerForm = {
          full_name: '',
          email: '',
          password: '',
          phone: '',
          department_id: '',
          student_id_no: '',
          academic_level: '1.1',
          advisor_id: '',
          designation: ''
        };
        this.mode = 'login';
        this.loginForm.email = registeredEmail;
        this.loginForm.password = registeredPassword;
      } catch (error) {
        this.error = error.message || 'Registration failed.';
      } finally {
        this.loading = false;
      }
    }
  }
};
</script>

<style scoped>
.login-page { min-height: 100vh; display: grid; place-items: center; padding: 20px; }
.login-card { width: min(460px, 100%); }
.mode-switch { display: flex; gap: 8px; flex-wrap: wrap; }
.mode-chip {
  border: 1px solid #bfd2ee;
  background: #eef5ff;
  color: #123d74;
  border-radius: 999px;
  padding: 8px 12px;
  font-weight: 600;
  cursor: pointer;
}
.mode-chip.active {
  background: var(--primary);
  color: #fff;
  border-color: var(--primary);
}
.field { display: flex; flex-direction: column; gap: 6px; font-size: 13px; color: var(--muted); }
.remember-option { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); }
.remember-option input { width: auto; height: auto; }
select { border: 1px solid #c9d8ef; border-radius: 8px; height: 38px; padding: 0 10px; color: var(--text); background: #fff; }
.error { margin: 0; color: #a33434; font-size: 13px; }
.success { margin: 0; color: #1c7a47; font-size: 13px; }
.demo { font-size: 13px; }
</style>
