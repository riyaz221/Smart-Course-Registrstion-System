<template>
  <section class="page">
    <h1>Login Page</h1>
    <form class="card" @submit.prevent="submitLogin">
      <label>Email or Student ID</label>
      <input v-model="form.identity" type="text" placeholder="Enter your email or student ID" required />

      <label>Password</label>
      <input v-model="form.password" type="password" placeholder="Enter your password" required />

      <button type="submit">Login</button>
    </form>
  </section>
</template>

<script>
export default {
  name: 'LoginPage',
  emits: ['login-success'],
  data() {
    return {
      form: {
        identity: '',
        password: ''
      }
    }
  },
  methods: {
    submitLogin() {
      this.$emit('login-success')
    }
  }
}
</script>

<style scoped>
.page {
  padding: 24px;
}

h1 {
  margin: 0 0 16px;
}

.card {
  max-width: 420px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 16px;
  background: #fff;
  border: 1px solid #d9e0e8;
  border-radius: 12px;
}

input {
  padding: 10px;
  border: 1px solid #c5ced8;
  border-radius: 8px;
}

button {
  margin-top: 8px;
  padding: 10px 14px;
  border: none;
  border-radius: 8px;
  background: #0a5db8;
  color: #fff;
  cursor: pointer;
}

button:hover {
  background: #2a75c8;
}
</style>
