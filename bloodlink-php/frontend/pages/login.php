<?php
require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
page_guest_only();
$base = app_base();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#fffafa">
<meta name="description" content="Sign in to BloodLink to find blood donors and manage patient requests.">
<title>Sign in · BloodLink</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=DM+Sans:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/style.css')) ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(asset('static/css/login.css')) ?>">
</head>
<body class="bl-login">
<svg class="bl-symbols" aria-hidden="true" focusable="false">
  <symbol id="bl-drop" viewBox="0 0 24 24"><path d="M12 2.2C12 2.2 5 10 5 15a7 7 0 0 0 14 0c0-5-7-12.8-7-12.8Z" fill="currentColor"/><path d="M8.6 13.2h1.9v-1.9h1v1.9h1.9v1h-1.9v1.9h-1v-1.9H8.6z" fill="currentColor" opacity=".45"/></symbol>
</svg>

<div class="bl-site-shell" id="top">
  <header class="bl-site-header">
    <a class="bl-logo" href="<?= htmlspecialchars(asset('index.php')) ?>" aria-label="BloodLink home">
      <span class="bl-logo-mark"><svg><use href="#bl-drop"></use></svg></span><span>BloodLink</span>
    </a>
    <nav class="bl-top-nav" aria-label="Main navigation">
      <a href="#top" data-i18n="navHome">Home</a>
      <a href="#login" data-i18n="navSignIn">Sign in</a>
    </nav>
    <div class="bl-header-actions">
      <div class="bl-language" role="group" aria-label="Choose language">
        <button type="button" class="is-active" data-language="en" aria-pressed="true">EN</button>
        <span aria-hidden="true"></span>
        <button type="button" data-language="bn" aria-pressed="false">বাং</button>
      </div>
      <button class="bl-theme" id="themeToggle" type="button" aria-label="Switch color theme"><span class="bl-theme-icon" aria-hidden="true">☾</span><span id="themeLabel">Dark mode</span></button>
      <a class="bl-header-join" href="<?= htmlspecialchars(asset('register.php')) ?>" data-i18n="createAccount">Create account</a>
    </div>
  </header>

  <main class="bl-main">
    <section class="bl-hero" aria-label="About BloodLink">
      <div class="bl-hero-art" aria-hidden="true">
        <div class="bl-art-orbit bl-orbit-one"></div><div class="bl-art-orbit bl-orbit-two"></div>
        <div class="bl-art-glow"></div><div class="bl-cells" id="bloodCells"></div>
        <div class="bl-art-drop"><svg><use href="#bl-drop"></use></svg><span></span></div>
        <div class="bl-art-plus bl-plus-one">+</div><div class="bl-art-plus bl-plus-two">+</div>
      </div>
      <div class="bl-hero-copy">
        <span class="bl-eyebrow"><i></i><span data-i18n="eyebrow">A COMMUNITY THAT CARES</span></span>
        <h1 data-i18n="heroTitle">Give blood. Help someone live.</h1>
        <p data-i18n="heroCopy">BloodLink brings people together to find donors, support patients and make help easier to reach.</p>
        <svg class="bl-ecg" viewBox="0 0 700 120" aria-hidden="true">
          <path class="bl-ecg-base" pathLength="1000" d="M0 60H120l10-10 10 10H210l12-48 16 92 12-44H340l10-12 12 12H700"/>
          <path class="bl-ecg-glow" pathLength="1000" d="M0 60H120l10-10 10 10H210l12-48 16 92 12-44H340l10-12 12 12H700"/>
        </svg>
        <div class="bl-stats" aria-label="BloodLink information">
          <div><b data-count="64">0</b><span data-i18n="districts">Bangladesh districts</span></div>
          <div><b data-count="8">0</b><span data-i18n="bloodGroups">Blood groups</span></div>
          <div><b data-count="1">0</b><span data-i18n="sharedGoal">Shared goal</span></div>
        </div>
      </div>
      <div class="bl-community">
        <span class="bl-community-icon"><svg><use href="#bl-drop"></use></svg></span>
        <span><strong data-i18n="communityTitle">Every connection matters</strong><small data-i18n="communityCopy">Find support from a caring community.</small></span>
        <span class="bl-community-heart" aria-hidden="true">♥</span>
      </div>
    </section>

    <section class="bl-auth-area" id="login" aria-labelledby="loginTitle">
      <div class="bl-card">
        <div class="bl-mobile-logo"><span class="bl-logo-mark"><svg><use href="#bl-drop"></use></svg></span><span>BloodLink</span></div>
        <div class="bl-card-intro">
          <span class="bl-card-kicker"><i></i><span data-i18n="secureAccess">SECURE MEMBER ACCESS</span></span>
          <h2 id="loginTitle" data-i18n="welcomeBack">Welcome back</h2>
          <p class="bl-sub" data-i18n="loginSub">Sign in to find donors or manage your requests.</p>
        </div>

        <form id="loginForm" novalidate>
          <div class="bl-field-wrap">
            <div class="bl-field" id="emailField">
              <svg class="bl-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></svg>
              <input id="loginEmail" name="email" type="email" autocomplete="username" placeholder=" " required aria-describedby="emailError">
              <label for="loginEmail" data-i18n="emailAddress">Email address</label>
            </div>
            <div class="bl-error" id="emailError" role="alert"></div>
          </div>

          <div class="bl-field-wrap">
            <div class="bl-field" id="passwordField">
              <svg class="bl-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <input id="loginPassword" name="password" type="password" autocomplete="current-password" placeholder=" " required aria-describedby="passwordError">
              <label for="loginPassword" data-i18n="password">Password</label>
              <button class="bl-eye" id="togglePassword" type="button" aria-label="Show password" data-i18n="show">Show</button>
            </div>
            <div class="bl-error" id="passwordError" role="alert"></div>
          </div>

          <div class="bl-row">
            <span class="bl-hint" data-i18n="registeredEmailHint">Use your registered email address.</span>
            <button class="bl-link" id="forgotPassword" type="button" data-i18n="forgotPassword">Forgot password?</button>
          </div>

          <button class="bl-submit" id="loginSubmit" type="submit">
            <span id="loginSubmitLabel" data-i18n="signIn">Sign in</span>
            <svg class="bl-submit-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            <span class="bl-spinner" aria-hidden="true"></span>
          </button>
          <div id="loginStatus" class="bl-status" role="status" aria-live="polite"></div>
        </form>

        <div class="bl-or"><span data-i18n="newToBloodlink">NEW TO BLOODLINK?</span></div>
        <a class="bl-create" href="<?= htmlspecialchars(asset('register.php')) ?>"><span data-i18n="createAccount">Create account</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        <p class="bl-secure"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 20 6v5c0 5-3.4 8.5-8 10-4.6-1.5-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg><span data-i18n="secureSignIn">Secure sign-in for your BloodLink account</span></p>
      </div>
    </section>
  </main>

  <footer class="bl-footer">
    <span>© <?= date('Y') ?> BloodLink</span>
    <span class="bl-footer-note"><i></i><span data-i18n="footerSecure">Your connection is protected</span></span>
    <a href="<?= htmlspecialchars(asset('register.php')) ?>" data-i18n="joinCommunity">Join the community</a>
  </footer>
</div>

<div class="bl-modal" id="resetModal" hidden>
  <div class="bl-modal-backdrop" data-close-reset></div>
  <section class="bl-modal-card" role="dialog" aria-modal="true" aria-labelledby="resetTitle" aria-describedby="resetDescription" tabindex="-1">
    <button class="bl-modal-close" type="button" data-close-reset aria-label="Close password reset">×</button>
    <span class="bl-reset-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="10" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
    <h2 id="resetTitle" data-i18n="resetTitle">Reset your password</h2>
    <p class="bl-reset-description" id="resetDescription" data-i18n="resetDescription">We’ll send a verification code to the email address registered with your account.</p>
    <div class="bl-reset-message" id="resetMessage" role="status" aria-live="polite"></div>

    <form id="resetEmailForm" class="bl-reset-form" novalidate>
      <label for="resetEmail" data-i18n="accountEmail">Account email</label>
      <input id="resetEmail" type="email" autocomplete="email" placeholder="name@example.com" required>
      <button class="bl-submit" id="sendResetCode" type="submit"><span data-i18n="sendCode">Send verification code</span><span class="bl-spinner" aria-hidden="true"></span></button>
    </form>

    <form id="resetCompleteForm" class="bl-reset-form" novalidate hidden>
      <label for="resetCode" data-i18n="verificationCode">6-digit verification code</label>
      <input id="resetCode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="Enter the code from your email" required data-i18n-placeholder="codePlaceholder">
      <label for="newPassword" data-i18n="newPassword">New password</label>
      <input id="newPassword" type="password" autocomplete="new-password" minlength="8" placeholder="At least 8 characters" required data-i18n-placeholder="passwordHint">
      <label for="confirmPassword" data-i18n="confirmPassword">Confirm new password</label>
      <input id="confirmPassword" type="password" autocomplete="new-password" minlength="8" placeholder="Re-enter your password" required data-i18n-placeholder="confirmPasswordHint">
      <button class="bl-submit" id="completeReset" type="submit"><span data-i18n="setNewPassword">Set new password</span><span class="bl-spinner" aria-hidden="true"></span></button>
      <button class="bl-resend" id="resendResetCode" type="button" data-i18n="resendCode">Send a new code</button>
    </form>
    <button class="bl-cancel-reset" type="button" data-close-reset data-i18n="backToSignIn">Back to sign in</button>
  </section>
</div>

<script>
window.APP_BASE = <?= json_encode($base) ?>;
</script>
<script src="<?= htmlspecialchars(asset('static/js/api.js')) ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/js/api.js') ?>"></script>
<script src="<?= htmlspecialchars(asset('static/js/login.js')) ?>?v=<?= (int) filemtime(dirname(__DIR__) . '/static/js/login.js') ?>"></script>
</body>
</html>
