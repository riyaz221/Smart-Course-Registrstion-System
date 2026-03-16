<template>
  <section class="page">
    <h1>Reports Page</h1>
    <div class="grid">
      <div class="card">
        <h3>Enrollment Report</h3>
        <p>Summary of enrolled students by department.</p>
      </div>
      <div class="card">
        <h3>Add/Drop Report</h3>
        <p>Track approved and rejected add/drop requests.</p>
      </div>
      <div class="card">
        <h3>Performance Report</h3>
        <p>Overall GPA and completion statistics.</p>
      </div>
    </div>
  </section>
</template>

<style scoped>
.page {
  padding: 24px;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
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
