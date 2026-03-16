<template>
  <section class="page">
    <h1>Register Page</h1>
    <form class="card" @submit.prevent="submitRegister">
      <label>Full Name</label>
      <input v-model="form.name" type="text" placeholder="Enter full name" required />

      <label>Email</label>
      <input v-model="form.email" type="email" placeholder="Enter email" required />

      <label>Student ID</label>
      <input v-model="form.studentId" type="text" placeholder="Enter student ID" />

      <label>Password</label>
      <input v-model="form.password" type="password" placeholder="Create password" required />

      <button type="submit">Register</button>
    </form>
  </section>
</template>

<script>
export default {
  name: 'RegisterPage',
  emits: ['register-success'],
  data() {
    return {
      form: {
        name: '',
        email: '',
        studentId: '',
        password: ''
      }
    }
  },
  methods: {
    submitRegister() {
      this.$emit('register-success')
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
  max-width: 460px;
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
