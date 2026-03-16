<template>
  <section class="page">
    <h1>Add/Drop Form</h1>
    <form class="card">
      <label>Student ID</label>
      <input type="text" placeholder="Enter student ID" />

      <label>Course Code</label>
      <input type="text" placeholder="Enter course code" />

      <label>Action</label>
      <select>
        <option>Add</option>
        <option>Drop</option>
      </select>

      <label>Reason</label>
      <textarea rows="4" placeholder="Write a short reason"></textarea>

      <button type="button">Submit Request</button>
    </form>
  </section>
</template>

<style scoped>
.page {
  padding: 24px;
}

.card {
  max-width: 480px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 16px;
  background: #fff;
  border: 1px solid #d9e0e8;
  border-radius: 12px;
}

input,
select,
textarea {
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
</style>
