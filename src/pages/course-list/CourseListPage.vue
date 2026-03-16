<template>
  <section class="page">
    <h1>Course List</h1>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Code</th>
            <th>Title</th>
            <th>Credits</th>
            <th>Section</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>CSE101</td>
            <td>Introduction to Programming</td>
            <td>3</td>
            <td>A</td>
          </tr>
          <tr>
            <td>CSE215</td>
            <td>Data Structures</td>
            <td>3</td>
            <td>B</td>
          </tr>
          <tr>
            <td>CSE331</td>
            <td>Database Systems</td>
            <td>3</td>
            <td>C</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<style scoped>
.page {
  padding: 24px;
}

.table-wrap {
  overflow-x: auto;
  background: #fff;
  border: 1px solid #d9e0e8;
  border-radius: 12px;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  padding: 12px;
  text-align: left;
  border-bottom: 1px solid #ebeff3;
}
</style>
