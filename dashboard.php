<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Productivity Tracker - Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  <header class="topbar">
    <h1>FocusFlow</h1>
    <div class="topbar-actions">
      <button id="dark-mode-toggle" class="ghost">Toggle Theme</button>
      <a class="ghost" href="./profile.php">Profile</a>
      <button id="logout-btn" class="ghost danger">Logout</button>
    </div>
  </header>

  <main class="dashboard-grid">
    <section class="card stats">
      <h2>Dashboard</h2>
      <div id="stats-cards" class="stats-grid"></div>
    </section>

    <section class="card">
      <h2>Progress (7 days)</h2>
      <canvas id="progressChart" height="130"></canvas>
    </section>

    <section class="card">
      <h2>Add Task</h2>
      <form id="task-form" class="stack">
        <input type="text" name="title" placeholder="Task title" required />
        <textarea name="description" placeholder="Description"></textarea>
        <input type="date" name="due_date" />
        <input type="datetime-local" name="reminder_at" />
        <select name="category_id" id="category-select"></select>
        <button type="submit">Create Task</button>
      </form>
      <form id="category-form" class="stack inline">
        <input type="text" name="name" placeholder="New category" required />
        <button type="submit">Add Category</button>
      </form>
    </section>

    <section class="card">
      <h2>Date-wise Tracking</h2>
      <div class="inline">
        <input type="date" id="filter-date" />
        <button id="clear-date-filter" class="ghost">Clear</button>
      </div>
      <ul id="task-list" class="task-list"></ul>
    </section>

    <section class="card">
      <h2>Notifications <span id="notif-badge">0</span></h2>
      <button id="mark-read-btn" class="ghost">Mark All Read</button>
      <ul id="notification-list" class="notification-list"></ul>
    </section>

    <section class="card">
      <h2>AI-Style Chat + Smart Suggestions</h2>
      <div id="chat-box" class="chat-box"></div>
      <form id="chat-form" class="inline">
        <input type="text" name="message" placeholder="Ask for productivity advice..." required />
        <button type="submit">Send</button>
      </form>
    </section>
  </main>

  <script src="../assets/js/app.js"></script>
  <script>
    App.initDashboard();
  </script>
</body>
</html>
