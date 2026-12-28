<?php
require_once __DIR__ . '/backend/includes/security.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Ballin - Login</title>

  <link rel="icon" href="icon.png">

  <link
    id="bootstrapCss"
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
  >

  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
  >

  <link
    href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap"
    rel="stylesheet"
  >

  <link rel="stylesheet" href="style.css">
</head>

<body data-page="login">

  <div class="auth">

    <aside class="side2" style="--photo:url('hero.webp')">

      <a
        class="logo"
        style="color:#fff;font-size:1.8rem;font-weight:800"
        href="index.html"
      >
        ballin<i style="color:#b9a4ff;font-style:normal">.</i>
      </a>

      <div class="pitch">
        <h2 data-i="side_h"></h2>
        <p data-i="side_p"></p>

        <ul class="points">
          <li>
            <i class="bi bi-cash-coin"></i>
            <span data-i="pt1"></span>
          </li>

          <li>
            <i class="bi bi-wallet2"></i>
            <span data-i="pt2"></span>
          </li>

          <li>
            <i class="bi bi-patch-check"></i>
            <span data-i="pt3"></span>
          </li>
        </ul>
      </div>

      <div class="floats">
        <div class="glass">
          <i class="bi bi-graph-up-arrow"></i>
          <div>
            <b>820 <span data-i="egp"></span></b>
            <small data-i="baller_pay"></small>
          </div>
        </div>

        <div class="glass">
          <i class="bi bi-plus-circle"></i>
          <div>
            <b>+600 <span data-i="egp"></span></b>
            <small data-i="baller_earn"></small>
          </div>
        </div>
      </div>

      <div style="opacity:.7;font-size:.85rem" data-i="copy"></div>

    </aside>

    <main class="formside">

      <div class="tools">

        <div class="avatars">
          <span>
            <img src="avatar.webp" alt="">
            <img src="avatar.webp" alt="">
            <img src="avatar.webp" alt="">
          </span>
        </div>

        <button class="tb" id="langButton"></button>
        <button class="tb" id="themeButton"></button>

      </div>

      <div class="box">

        <h1 data-i="login_h"></h1>
        <p class="hint" data-i="login_p"></p>

        <form
          id="loginForm"
          action="backend/auth/login.php"
          method="POST"
          novalidate
        >

          <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>"
          >

          <label class="lbl" for="email" data-i="email"></label>

          <div class="iw">
            <i class="bi bi-envelope"></i>

            <input
              id="email"
              name="email"
              class="field"
              type="email"
              autocomplete="email"
            >
          </div>

          <span class="err" id="errEmail" data-i=""></span>

          <label class="lbl mt-2" for="password" data-i="password"></label>

          <div class="pw iw">

            <i class="bi bi-lock"></i>

            <input
              id="password"
              name="password"
              class="field"
              type="password"
              autocomplete="current-password"
            >

            <button type="button" data-title="show">
              <i class="bi bi-eye"></i>
            </button>

          </div>

          <span class="err" id="errPassword" data-i=""></span>

          <div class="text-end mb-3">
            <a
              href="forgot.html"
              style="color:var(--acc);font-weight:600;font-size:.88rem"
              data-i="forgot"
            ></a>
          </div>

          <span class="err mb-2" id="errForm" data-i=""></span>

          <button
            type="submit"
            class="btn-m w-100"
            style="padding:.8rem"
            data-i="login_btn"
          ></button>

        </form>

        <p class="text-center mt-3 hint">

          <span data-i="new_here"></span>

          <a
            href="register.html"
            style="color:var(--acc);font-weight:700"
            data-i="create"
          ></a>

        </p>

      </div>

    </main>

  </div>

  <script src="app.js"></script>

</body>
</html>