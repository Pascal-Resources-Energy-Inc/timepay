@extends('layouts.app')

@section('content')
<div class="login-shell">
  <div class="login-card">
    <div class="login-content">
      <div class="auth-panels" id="auth-panels">
      <div class="auth-panel login-panel" id="login-panel">
      <div class="login-heading">
        <p class="login-app-name">{{ config('app.name', 'Laravel') }}</p>
        <h1>Login</h1>
        <p>HERA - Human Employee Resources Access.</p>
      </div>

      <form method="POST" action="{{ route('login') }}" aria-label="{{ __('Login') }}" onsubmit="show()">
        @csrf
        <div class="login-field">
          <label for="email">Email</label>
          <input id="email" type="email" class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }}" name="email" value="{{ old('email') }}" placeholder="Email Address" required autofocus autocomplete="username" spellcheck="false">
        </div>
        <div class="login-field">
          <label for="password">Password</label>
          <div class="password-field">
            <input id="password" type="password" class="form-control{{ $errors->has('password') ? ' is-invalid' : '' }}" placeholder="********" name="password" required autocomplete="current-password">
            <button class="password-toggle" id="password-toggle" type="button" aria-controls="password" aria-label="Show password" aria-pressed="false">
              <span class="password-eye" aria-hidden="true"></span>
            </button>
          </div>
        </div>
        <div class="forgot-password"><a href="{{ route('password.request') }}" id="show-reset">Forgot password?</a></div>
        @if($errors->any() && request('reset') !== '1')
          <div class="alert alert-danger alert-dismissable" role="alert">
            <button aria-hidden="true" data-dismiss="alert" class="close" type="button">x</button>
            <strong>{{ $errors->first() }}</strong>
          </div>
        @endif
        <input type="submit" value="Log In" class="btn btn-primary login-submit">
      </form>
      </div>
      <div class="auth-panel reset-panel" id="reset-panel" aria-hidden="true" inert>
        <div class="login-heading">
          <p class="login-app-name">{{ config('app.name', 'Laravel') }}</p>
          <h1>Forgot password?</h1>
          <p>Enter your email address and we'll send you a password reset link.</p>
        </div>
        <form method="POST" action="{{ route('password.email') }}" onsubmit="show()">
          @csrf
          <div class="login-field">
            <label for="reset-email">Email</label>
            <input id="reset-email" type="email" class="form-control{{ request('reset') === '1' && $errors->has('email') ? ' is-invalid' : '' }}" name="email" value="{{ request('reset') === '1' ? old('email') : '' }}" placeholder="Email Address" required autocomplete="email">
          </div>
          @if(request('reset') === '1' && $errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
          @endif
          @if(request('reset') === '1' && session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
          @endif
          <button type="submit" class="btn btn-primary login-submit">Send Password Reset Link</button>
        </form>
        <div class="back-to-login"><a href="{{ route('login') }}" id="show-login">Back to login</a></div>
      </div>
      </div>
    </div>

    <div class="login-visual">
      <div class="visual-inner"><img src="{{ asset('login_css/images/hera_front_optimized.png') }}" alt="" width="1600" height="527" class="login-image"></div>
      @php
        $quickLinks = [
          ['label' => 'COE Request', 'url' => url('/external/coe-request'), 'icon' => 'ti-file'],
          ['label' => 'Exit Interview Form', 'url' => route('exit-interview.public.create'), 'icon' => 'bi-box-arrow-right'],
          ['label' => 'Marketing Material Release', 'url' => route('marketing-material-releases.public.create'), 'icon' => 'ti-announcement'],
        ];
        $visibleQuickLinks = array_slice($quickLinks, 0, 2);
        $collapsedQuickLinks = array_slice($quickLinks, 2);
      @endphp
      <nav class="quick-links" aria-labelledby="quick-links-title">
        <div class="quick-links-title" id="quick-links-title">Quick Links</div>
        <div class="quick-links-list">
          @foreach($visibleQuickLinks as $quickLink)
            <a class="quick-link" href="{{ $quickLink['url'] }}">
              <i class="{{ $quickLink['icon'] }} quick-link-icon" aria-hidden="true"></i>
              <span>{{ $quickLink['label'] }}</span>
              <i class="ti-angle-right quick-link-chevron" aria-hidden="true"></i>
            </a>
          @endforeach
          @if(count($collapsedQuickLinks) > 0)
            <div class="collapse" id="quick-links-more">
              @foreach($collapsedQuickLinks as $quickLink)
                <a class="quick-link" href="{{ $quickLink['url'] }}">
                  <i class="{{ $quickLink['icon'] }} quick-link-icon" aria-hidden="true"></i>
                  <span>{{ $quickLink['label'] }}</span>
                  <i class="ti-angle-right quick-link-chevron" aria-hidden="true"></i>
                </a>
              @endforeach
            </div>
            <button class="quick-links-toggle collapsed" type="button" data-toggle="collapse" data-target="#quick-links-more" aria-expanded="false" aria-controls="quick-links-more">
              <span class="quick-links-toggle-more">Show {{ count($collapsedQuickLinks) }} more links</span>
              <span class="quick-links-toggle-less">Show fewer links</span>
              <i class="ti-angle-down" aria-hidden="true"></i>
            </button>
          @endif
        </div>
      </nav>
    </div>

  </div>
</div>
<style>
  body { min-height: 100vh; background: #f3f7f8; color: #203744; }
  #app { width: 100%; }
  #app main { padding: 0 !important; }
  .login-shell { min-height: 100vh; min-height: 100dvh; display: flex; align-items: center; justify-content: center; padding: 32px; }
  .login-card { display: grid; grid-template-columns: minmax(0, 520px) minmax(0, 480px); width: 100%; max-width: 1000px; background: #fff; border: 1px solid #e1ebee; border-radius: 18px; box-shadow: 0 18px 60px rgba(30, 68, 83, .08); overflow: hidden; }
  .login-content { grid-column: 2; grid-row: 1; width: 100%; padding: 50px clamp(32px, 5vw, 58px); }
  .auth-panels { display: grid; overflow: hidden; }
  .auth-panel { grid-column: 1; grid-row: 1; min-width: 0; transition: transform .3s ease, opacity .3s ease, visibility 0s linear .3s; }
  .login-panel { transition-delay: 0s; }
  .reset-panel { visibility: hidden; opacity: 0; transform: translateX(100%); }
  .auth-panels.is-reset .login-panel { visibility: hidden; opacity: 0; transform: translateX(-100%); transition-delay: 0s, 0s, .3s; }
  .auth-panels.is-reset .reset-panel { visibility: visible; opacity: 1; transform: translateX(0); transition-delay: 0s; }
  @media (prefers-reduced-motion: reduce) { .auth-panel { transition: none; } }
  .login-visual { grid-column: 1; grid-row: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 44px; background: #cde9f1; }
  .visual-inner { width: 100%; max-width: 390px; text-align: center; }
  .login-image { display: block; width: 100%; height: auto; }
  .login-heading { margin-bottom: 30px; }
  .login-heading .login-app-name { margin: 0 0 16px; color: #2c7892; font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
  .login-heading h1 { margin: 0 0 9px; color: #1c3544; font-size: clamp(1.75rem, 1.5rem + .7vw, 2.125rem); font-weight: 700; line-height: 1.2; }
  .login-heading p { margin: 0; color: #637985; font-size: 14px; line-height: 1.5; }
  .login-field { margin-bottom: 18px; }
  .login-field label { display: block; margin-bottom: 8px; color: #304957; font-size: 14px; font-weight: 600; }
  .login-field .form-control { width: 100%; height: 48px; padding: 0 14px; border: 1px solid #ccdce1; border-radius: 8px; color: #203744; background: #fff; font-size: 16px; }
  .login-field .form-control::placeholder { color: #81949d; }
  .login-field .form-control:focus { border-color: #3e8ba3; box-shadow: 0 0 0 3px rgba(62, 139, 163, .16); }
  .login-field .form-control.is-invalid { border-color: #dc3545; }
  .password-field { position: relative; }
  .password-field .form-control { padding-right: 54px; }
  .password-toggle { position: absolute; top: 50%; right: 4px; display: flex; align-items: center; justify-content: center; width: 44px; height: 44px; padding: 0; border: 0; border-radius: 6px; background: transparent; color: #617988; cursor: pointer; transform: translateY(-50%); }
  .password-toggle:hover, .password-toggle:focus { background: #eef6f8; color: #236e88; }
  .password-toggle:focus-visible, .quick-links-toggle:focus-visible, .quick-link:focus-visible, .forgot-password a:focus-visible, .back-to-login a:focus-visible, .login-submit:focus-visible { outline: 2px solid #277e9c; outline-offset: 2px; }
  .password-eye { position: relative; display: block; width: 17px; height: 11px; border: 2px solid currentColor; border-radius: 50%; }
  .password-eye::before { content: ''; position: absolute; top: 50%; left: 50%; width: 5px; height: 5px; border-radius: 50%; background: currentColor; transform: translate(-50%, -50%); }
  .password-eye.is-visible::after { content: ''; position: absolute; top: 50%; left: 50%; width: 20px; height: 2px; background: currentColor; transform: translate(-50%, -50%) rotate(-35deg); }
  .forgot-password { margin: -2px 0 23px; text-align: right; }
  .forgot-password a { color: #24718d; font-size: 13px; font-weight: 600; }
  .back-to-login { margin-top: 20px; text-align: center; }
  .back-to-login a { color: #24718d; font-size: 13px; font-weight: 600; }
  .login-submit { width: 100%; min-height: 48px; border: 0; border-radius: 8px; background: #247c98; color: #fff; font-size: 15px; font-weight: 700; }
  .login-submit:hover, .login-submit:focus { background: #1b6680; color: #fff; }
  .quick-links { width: 100%; max-width: 390px; margin-top: 20px; padding-top: 14px; border-top: 1px solid #9dc9d5; }
  .quick-links-title { margin-bottom: 4px; color: #304957; font-size: 13px; font-weight: 700; }
  .quick-link { display: flex; align-items: center; gap: 11px; min-height: 38px; padding: 5px 10px; border-radius: 6px; color: #526b79; font-size: 13px; text-decoration: none !important; }
  .quick-link:hover, .quick-link:focus-visible, .quick-links-toggle:hover, .quick-links-toggle:focus-visible { background: rgba(255, 255, 255, .45); color: #1b6680; }
  .quick-link-icon { width: 20px; color: #6795a5; text-align: center; }
  .quick-link span { flex: 1; }
  .quick-link-chevron { color: #91a5af; font-size: 10px; }
  .quick-links-toggle { display: flex; align-items: center; justify-content: space-between; width: 100%; min-height: 38px; padding: 5px 10px; border: 0; border-radius: 6px; background: transparent; color: #24718d; font-size: 13px; font-weight: 600; cursor: pointer; }
  .quick-links-toggle-more, .quick-links-toggle.collapsed .quick-links-toggle-less { display: none; }
  .quick-links-toggle.collapsed .quick-links-toggle-more { display: inline; }
  .quick-links-toggle:not(.collapsed) .ti-angle-down { transform: rotate(180deg); }
  @media (max-width: 767px) {
    .login-shell { align-items: flex-start; padding: 16px; }
    .login-card { grid-template-columns: minmax(0, 1fr); max-width: 480px; }
    .login-visual { display: contents; }
    .visual-inner { grid-column: 1; grid-row: 1; max-width: none; padding: 20px 28px; background: #cde9f1; }
    .login-image { max-width: 150px; }
    .quick-links { grid-column: 1; grid-row: 3; max-width: none; margin: 0; padding: 14px 28px; background: #cde9f1; }
    .login-content { grid-column: 1; grid-row: 2; padding: 32px 28px; }
    .login-heading { margin-bottom: 24px; }
  }
  @media (max-width: 360px) { .login-shell { padding: 10px; } .login-content { padding: 28px 20px; } }
</style>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var panels = document.getElementById('auth-panels');
    var loginPanel = document.getElementById('login-panel');
    var resetPanel = document.getElementById('reset-panel');
    var showReset = document.getElementById('show-reset');
    var showLogin = document.getElementById('show-login');
    var resetEmail = document.getElementById('reset-email');
    var passwordInput = document.getElementById('password');
    var passwordToggle = document.getElementById('password-toggle');
    function setResetView(isReset, focusField) {
      panels.classList.toggle('is-reset', isReset);
      loginPanel.setAttribute('aria-hidden', isReset ? 'true' : 'false');
      resetPanel.setAttribute('aria-hidden', isReset ? 'false' : 'true');
      loginPanel.inert = isReset;
      resetPanel.inert = !isReset;
      var url = new URL(window.location.href);
      if (isReset) url.searchParams.set('reset', '1');
      else url.searchParams.delete('reset');
      window.history.replaceState(null, '', url.toString());
      if (focusField) (isReset ? resetEmail : document.getElementById('email')).focus({ preventScroll: true });
    }
    showReset.addEventListener('click', function (event) {
      event.preventDefault();
      if (!resetEmail.value) resetEmail.value = document.getElementById('email').value;
      setResetView(true, true);
    });
    showLogin.addEventListener('click', function (event) {
      event.preventDefault();
      setResetView(false, true);
    });
    if (new URL(window.location.href).searchParams.get('reset') === '1') setResetView(true, true);
    if (!passwordInput || !passwordToggle) return;
    passwordToggle.addEventListener('click', function () {
      var willShowPassword = passwordInput.type === 'password';
      var eye = passwordToggle.querySelector('.password-eye');
      passwordInput.type = willShowPassword ? 'text' : 'password';
      passwordToggle.setAttribute('aria-pressed', willShowPassword ? 'true' : 'false');
      passwordToggle.setAttribute('aria-label', willShowPassword ? 'Hide password' : 'Show password');
      if (eye) eye.classList.toggle('is-visible', willShowPassword);
    });
  });
</script>
@endsection
