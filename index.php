<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Productivity Tracker - Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css" />
</head>
<body class="auth-page">
  <main class="auth-card">
    <h1>Welcome Back</h1>
    <p>Log in to continue your productivity streak.</p>
    <form id="login-form" class="stack">
      <input type="email" name="email" placeholder="Email" required />
      <input type="password" name="password" placeholder="Password" required />
      <button type="submit">Login</button>
    </form>
    <p class="small">No account? <a href="./signup.php">Create one</a></p>
    <p id="auth-message" class="message"></p>
  </main>
  <script src="../assets/js/app.js"></script>
  <script>
    App.guardGuest();
    App.bindLogin();
  </script>
</body>
</html>
