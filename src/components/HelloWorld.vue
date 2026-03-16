<template>
  <div class="login-page">
    <div class="login-card">
      <h1>{{ msg }}</h1>
      <h2>Student Login</h2>

      <form @submit.prevent="handleLogin">
        <label for="identity">Student ID or Email</label>
        <input
          id="identity"
          v-model="form.identity"
          type="text"
          placeholder="Enter student ID or email"
          required
        />

        <label for="password">Password</label>
        <input
          id="password"
          v-model="form.password"
          type="password"
          placeholder="Enter password"
          required
        />

        <button type="submit" :disabled="loading">
          {{ loading ? 'Logging in...' : 'Login' }}
        </button>
      </form>

      <p v-if="message" :class="isError ? 'error' : 'success'">
        {{ message }}
      </p>
    </div>
  </div>
</template>

<script>
export default {
  name: 'HelloWorld',
  props: {
    msg: String
  },
  data() {
    return {
      loading: false,
      message: '',
      isError: false,
      form: {
        identity: '',
        password: ''
      }
    }
  },
  methods: {
    async handleLogin() {
      this.loading = true
      this.message = ''
      this.isError = false

      try {
        const response = await fetch('/smartcourseregistrationsystem/backend/student_login/login.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(this.form)
        })

        const result = await response.json()

        if (!response.ok || !result.success) {
          this.isError = true
          this.message = result.message || 'Login failed.'
          return
        }

        this.message = `Welcome, ${result.student.name}`
      } catch (error) {
        this.isError = true
        this.message = 'Server error. Please try again.'
      } finally {
        this.loading = false
      }
    }
  }
}
</script>

<style scoped>
.login-page {
  min-height: 70vh;
  display: flex;
  align-items: center;
  justify-content: center;
}

.login-card {
  width: 100%;
  max-width: 420px;
  padding: 28px;
  border-radius: 12px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
  background: #fff;
  text-align: left;
}

h1 {
  margin: 0 0 8px;
  font-size: 22px;
}

h2 {
  margin: 0 0 20px;
  font-size: 20px;
}

form {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

label {
  font-size: 14px;
  font-weight: 600;
}

input {
  padding: 10px 12px;
  border: 1px solid #ccd1d7;
  border-radius: 8px;
  font-size: 14px;
}

button {
  margin-top: 10px;
  padding: 11px 14px;
  border: none;
  border-radius: 8px;
  background: #124fba;
  color: #fff;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

button:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

p {
  margin-top: 14px;
  font-size: 14px;
}

.success {
  color: #0d7b3d;
}

.error {
  color: #c62828;
}
</style>
