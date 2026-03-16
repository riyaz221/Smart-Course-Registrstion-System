<template>
  <section class="page">
    <h1>Notifications</h1>
    <div class="feed">
      <article class="card">
        <h3>Course Add Approved</h3>
        <p>Your request for CSE331 section C was approved.</p>
      </article>
      <article class="card">
        <h3>Advisor Comment</h3>
        <p>Please complete your prerequisite before next registration.</p>
      </article>
      <article class="card">
        <h3>Deadline Reminder</h3>
        <p>Add/drop deadline is March 15, 2026.</p>
      </article>
    </div>
  </section>
</template>

<style scoped>
.page {
  padding: 24px;
}

.feed {
  display: grid;
  gap: 12px;
}

.card {
  padding: 14px;
  background: #fff;
  border: 1px solid #d9e0e8;
  border-radius: 12px;
}

h3 {
  margin: 0 0 6px;
}

p {
  margin: 0;
}
</style>
