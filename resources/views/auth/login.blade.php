<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Student Management System - Login</title>
        <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/login/css/login.css') }}">
    </head>
<body>
    <main class="vs-wrap">
  <section class="vs-form-side"><div class="vs-fw">
    <a class="vs-brand" href="#">▦ Vista</a>
    <h1 class="vs-h1">Sign in</h1><p class="vs-sub">Student Management System</p>
    <form data-auth novalidate>
      <div class="vs-field"><label for="vs-email">Email</label><input id="vs-email" type="email" autocomplete="email" placeholder="you@vista.app" required></div>
      <div class="vs-field"><label for="vs-pw">Password</label><div class="vs-pw"><input id="vs-pw" type="password" autocomplete="current-password" placeholder="Your password" required><button type="button" class="vs-toggle" data-pw-toggle="vs-pw" aria-pressed="false" aria-label="Toggle password">Show</button></div></div>
      <div class="vs-row"><label class="vs-check"><input type="checkbox"> Remember me</label><a href="#" class="vs-link">Forgot password?</a></div>
      <button type="submit" class="vs-btn">Sign in</button>
      <div class="vs-ssos"><button type="button">Google</button><button type="button">GitHub</button></div>
    </form>
    <p class="vs-foot-t">No account yet? <a href="#" class="vs-link">Create one</a></p>
    <footer class="vs-foot"><span class="x-by"></span></footer>
  </div></section>
  <aside class="vs-brand-side" aria-hidden="true"><div class="vs-quote"><p>Manage students smarter. Make education better</p></div></aside>
</main>
 <script src="{{ asset('assets/login/js/login.js') }}"></script>
</body>
</html>

