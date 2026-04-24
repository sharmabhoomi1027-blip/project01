<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Productivity Tracker - Signup</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css" />
</head>
<body class="auth-page">
  <main class="auth-card">
    <h1>Create Account</h1>
    <p>Start tracking your productivity from today.</p>
    <form id="signup-form" class="stack">
      <input type="text" name="name" placeholder="Full name" required />
      <input type="email" name="email" placeholder="Email" required />
      <input type="password" name="password" placeholder="Password (8+ chars)" required />
      <button type="submit">Sign Up</button>
    </form>
    <p class="small">Already have an account? <a href="./index.php">Log in</a></p>
    <p id="auth-message" class="message"></p>
  </main>
  <script src="../assets/js/app.js"></script>
  <script>
    App.guardGuest();
    App.bindSignup();
  </script>
</body>
</html>
