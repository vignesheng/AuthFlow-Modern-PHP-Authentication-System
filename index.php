<?php
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error   = '';
$success = '';
$active  = 'login'; // which tab is active

// ── Handle Registration ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $active   = 'register';
    $fullname = trim($_POST['fullname'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (empty($fullname) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins  = $db->prepare("INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)");
            $ins->bind_param("sss", $fullname, $email, $hash);
            if ($ins->execute()) {
                $success = 'Account created! You can now log in.';
                $active  = 'login';
            } else {
                $error = 'Registration failed. Please try again.';
            }
            $ins->close();
        }
        $stmt->close();
        $db->close();
    }
}

// ── Handle Login ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $active   = 'login';
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, fullname, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id']   = $row['id'];
                $_SESSION['fullname']  = $row['fullname'];
                $_SESSION['email']     = $email;
                header("Location: dashboard.php");
                exit();
            } else {
                $error = 'Incorrect password.';
            }
        } else {
            $error = 'No account found with that email.';
        }
        $stmt->close();
        $db->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>AuthFlow — Sign In</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:       #080a10;
      --surface:  #0f1218;
      --card:     #151922;
      --line:     rgba(255,255,255,0.07);
      --line2:    rgba(255,255,255,0.13);
      --text:     #e2e5ef;
      --text2:    #7a7f96;
      --text3:    #3d4158;
      --accent:   #6366f1;
      --accent2:  #4f52d4;
      --glow:     rgba(99,102,241,0.18);
      --green:    #22d3a0;
      --red:      #f87171;
      --red-bg:   rgba(248,113,113,0.08);
      --r:        10px;
      --r-lg:     16px;
      --r-xl:     22px;
    }

    html, body { height: 100%; }

    body {
      font-family: 'Sora', sans-serif;
      background: var(--bg);
      color: var(--text);
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 1.5rem;
      overflow-x: hidden;
    }

    /* grid bg */
    body::before {
      content: '';
      position: fixed; inset: 0;
      background-image:
        linear-gradient(var(--line) 1px, transparent 1px),
        linear-gradient(90deg, var(--line) 1px, transparent 1px);
      background-size: 44px 44px;
      pointer-events: none;
    }

    /* glow orb */
    .orb {
      position: fixed;
      border-radius: 50%;
      filter: blur(80px);
      pointer-events: none;
      animation: pulse 6s ease-in-out infinite;
    }
    .orb-1 { width:500px; height:500px; background:rgba(99,102,241,0.12); top:-150px; left:50%; transform:translateX(-50%); }
    .orb-2 { width:300px; height:300px; background:rgba(34,211,160,0.07); bottom:-80px; right:-80px; animation-delay:3s; }

    @keyframes pulse {
      0%,100% { opacity:.7; transform:translateX(-50%) scale(1); }
      50%      { opacity:1;  transform:translateX(-50%) scale(1.05); }
    }
    .orb-2 { animation: pulse2 6s 3s ease-in-out infinite; }
    @keyframes pulse2 {
      0%,100% { opacity:.5; }
      50%      { opacity:.9; }
    }

    /* card */
    .card {
      position: relative;
      z-index: 1;
      background: var(--card);
      border: 1px solid var(--line2);
      border-radius: var(--r-xl);
      padding: 2.5rem 2.25rem;
      width: 100%;
      max-width: 440px;
      box-shadow: 0 24px 80px rgba(0,0,0,0.5), 0 0 0 1px rgba(99,102,241,0.08);
      animation: cardIn .5s cubic-bezier(.16,1,.3,1) both;
    }

    @keyframes cardIn {
      from { opacity:0; transform:translateY(24px) scale(.97); }
      to   { opacity:1; transform:translateY(0) scale(1); }
    }

    /* logo */
    .logo {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 2rem;
    }
    .logo-icon {
      width: 40px; height: 40px;
      background: linear-gradient(135deg, var(--accent), var(--green));
      border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      font-size: 18px;
      box-shadow: 0 4px 16px var(--glow);
    }
    .logo-text {
      font-size: 18px;
      font-weight: 700;
      letter-spacing: -0.3px;
      background: linear-gradient(90deg, #fff, var(--text2));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    /* tabs */
    .tabs {
      display: flex;
      background: var(--surface);
      border: 1px solid var(--line2);
      border-radius: var(--r);
      padding: 4px;
      margin-bottom: 1.75rem;
      gap: 4px;
    }

    .tab-btn {
      flex: 1;
      padding: 9px;
      border: none;
      border-radius: 8px;
      background: transparent;
      color: var(--text2);
      font-size: 13px;
      font-weight: 600;
      font-family: 'Sora', sans-serif;
      cursor: pointer;
      transition: all .2s;
      letter-spacing: 0.2px;
    }
    .tab-btn.active {
      background: var(--card);
      color: var(--text);
      box-shadow: 0 1px 6px rgba(0,0,0,0.3);
    }

    /* form sections */
    .form-section { display: none; }
    .form-section.active { display: block; animation: fadeIn .3s ease; }

    @keyframes fadeIn {
      from { opacity:0; transform:translateY(8px); }
      to   { opacity:1; transform:translateY(0); }
    }

    .form-title {
      font-size: 20px;
      font-weight: 700;
      letter-spacing: -0.4px;
      margin-bottom: 4px;
    }
    .form-sub {
      font-size: 13px;
      color: var(--text2);
      margin-bottom: 1.5rem;
    }

    /* alerts */
    .alert {
      padding: 12px 14px;
      border-radius: var(--r);
      font-size: 13px;
      font-weight: 500;
      margin-bottom: 1.25rem;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .alert-error {
      background: var(--red-bg);
      border: 1px solid rgba(248,113,113,0.2);
      color: var(--red);
    }
    .alert-success {
      background: rgba(34,211,160,0.08);
      border: 1px solid rgba(34,211,160,0.2);
      color: var(--green);
    }

    /* fields */
    .field { margin-bottom: 1rem; }

    .field label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: var(--text2);
      text-transform: uppercase;
      letter-spacing: 0.6px;
      margin-bottom: 7px;
    }

    .field input {
      width: 100%;
      background: var(--surface);
      border: 1px solid var(--line2);
      border-radius: var(--r);
      padding: 11px 14px;
      color: var(--text);
      font-size: 14px;
      font-family: 'Sora', sans-serif;
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .field input::placeholder { color: var(--text3); }
    .field input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
    }

    /* password wrapper */
    .pw-wrap { position: relative; }
    .pw-wrap input { padding-right: 44px; }
    .pw-toggle {
      position: absolute;
      right: 12px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none;
      cursor: pointer; color: var(--text3);
      padding: 4px;
      transition: color .15s;
    }
    .pw-toggle:hover { color: var(--text2); }
    .pw-toggle svg { width: 16px; height: 16px; stroke: currentColor; stroke-width: 2; fill: none; }

    /* submit btn */
    .submit-btn {
      width: 100%;
      padding: 13px;
      background: linear-gradient(135deg, var(--accent), #818cf8);
      color: #fff;
      border: none;
      border-radius: var(--r);
      font-size: 14px;
      font-weight: 700;
      font-family: 'Sora', sans-serif;
      cursor: pointer;
      letter-spacing: 0.3px;
      margin-top: 0.25rem;
      transition: opacity .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 4px 20px var(--glow);
    }
    .submit-btn:hover { opacity:.9; box-shadow: 0 6px 28px rgba(99,102,241,0.4); }
    .submit-btn:active { transform: scale(0.98); }

    /* divider */
    .divider {
      display: flex;
      align-items: center;
      gap: 12px;
      margin: 1.25rem 0;
      color: var(--text3);
      font-size: 12px;
    }
    .divider::before, .divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background: var(--line2);
    }

    /* footer */
    .card-footer {
      text-align: center;
      margin-top: 1.25rem;
      font-size: 13px;
      color: var(--text2);
    }
    .card-footer a {
      color: var(--accent);
      text-decoration: none;
      font-weight: 600;
    }
    .card-footer a:hover { text-decoration: underline; }

    /* strength bar */
    .strength-bar {
      display: flex;
      gap: 4px;
      margin-top: 6px;
    }
    .strength-seg {
      flex: 1; height: 3px;
      border-radius: 3px;
      background: var(--line2);
      transition: background .3s;
    }
    .strength-label {
      font-size: 11px;
      color: var(--text3);
      margin-top: 4px;
    }

    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: var(--bg); }
    ::-webkit-scrollbar-thumb { background: var(--card); border-radius: 6px; }

    @media (max-width: 480px) {
      .card { padding: 2rem 1.5rem; }
    }
  </style>
</head>
<body>

<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<div class="card">

  <div class="logo">
    <div class="logo-icon">◈</div>
    <span class="logo-text">AuthFlow</span>
  </div>

  <!-- Tabs -->
  <div class="tabs">
    <button class="tab-btn <?= $active==='login'?'active':'' ?>" onclick="switchTab('login')">Sign In</button>
    <button class="tab-btn <?= $active==='register'?'active':'' ?>" onclick="switchTab('register')">Create Account</button>
  </div>

  <!-- Alerts -->
  <?php if ($error): ?>
    <div class="alert alert-error">
      <svg width="15" height="15" viewBox="0 0 15 15" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7.5" cy="7.5" r="6"/><line x1="7.5" y1="4.5" x2="7.5" y2="8"/><circle cx="7.5" cy="10.5" r=".5" fill="currentColor"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success">
      <svg width="15" height="15" viewBox="0 0 15 15" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7.5" cy="7.5" r="6"/><polyline points="5,7.5 7,9.5 10,6"/></svg>
      <?= htmlspecialchars($success) ?>
    </div>
  <?php endif; ?>

  <!-- LOGIN FORM -->
  <div class="form-section <?= $active==='login'?'active':'' ?>" id="login-section">
    <div class="form-title">Welcome back</div>
    <div class="form-sub">Sign in to your account to continue</div>

    <form method="POST" action="">
      <input type="hidden" name="action" value="login" />

      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" required
               value="<?= $active==='login' ? htmlspecialchars($_POST['email'] ?? '') : '' ?>" />
      </div>

      <div class="field">
        <label>Password</label>
        <div class="pw-wrap">
          <input type="password" name="password" id="login-pw" placeholder="••••••••" required />
          <button type="button" class="pw-toggle" onclick="togglePw('login-pw', this)">
            <svg viewBox="0 0 16 16"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z"/><circle cx="8" cy="8" r="2"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="submit-btn">Sign In →</button>
    </form>

    <div class="card-footer">
      Don't have an account? <a href="#" onclick="switchTab('register')">Create one</a>
    </div>
  </div>

  <!-- REGISTER FORM -->
  <div class="form-section <?= $active==='register'?'active':'' ?>" id="register-section">
    <div class="form-title">Create account</div>
    <div class="form-sub">Join in seconds. No credit card needed.</div>

    <form method="POST" action="">
      <input type="hidden" name="action" value="register" />

      <div class="field">
        <label>Full Name</label>
        <input type="text" name="fullname" placeholder="John Doe" required
               value="<?= $active==='register' ? htmlspecialchars($_POST['fullname'] ?? '') : '' ?>" />
      </div>

      <div class="field">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" required
               value="<?= $active==='register' ? htmlspecialchars($_POST['email'] ?? '') : '' ?>" />
      </div>

      <div class="field">
        <label>Password</label>
        <div class="pw-wrap">
          <input type="password" name="password" id="reg-pw" placeholder="Min. 6 characters" required oninput="checkStrength(this.value)" />
          <button type="button" class="pw-toggle" onclick="togglePw('reg-pw', this)">
            <svg viewBox="0 0 16 16"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z"/><circle cx="8" cy="8" r="2"/></svg>
          </button>
        </div>
        <div class="strength-bar">
          <div class="strength-seg" id="s1"></div>
          <div class="strength-seg" id="s2"></div>
          <div class="strength-seg" id="s3"></div>
          <div class="strength-seg" id="s4"></div>
        </div>
        <div class="strength-label" id="strength-label">Enter a password</div>
      </div>

      <div class="field">
        <label>Confirm Password</label>
        <div class="pw-wrap">
          <input type="password" name="confirm" id="reg-confirm" placeholder="Re-enter password" required />
          <button type="button" class="pw-toggle" onclick="togglePw('reg-confirm', this)">
            <svg viewBox="0 0 16 16"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z"/><circle cx="8" cy="8" r="2"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="submit-btn">Create Account →</button>
    </form>

    <div class="card-footer">
      Already have an account? <a href="#" onclick="switchTab('login')">Sign in</a>
    </div>
  </div>

</div>

<script>
  function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach((b,i) => {
      b.classList.toggle('active', (i===0&&tab==='login')||(i===1&&tab==='register'));
    });
    document.getElementById('login-section').classList.toggle('active', tab==='login');
    document.getElementById('register-section').classList.toggle('active', tab==='register');
  }

  function togglePw(id, btn) {
    const inp = document.getElementById(id);
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    btn.querySelector('svg').innerHTML = show
      ? '<path d="M2 2l12 12M6.5 6.5A3 3 0 0 0 8 11a3 3 0 0 0 3-3"/><path d="M9.9 4.2A7 7 0 0 1 15 8s-2.5 5-7 5c-1 0-2-.2-2.9-.6"/><path d="M1 8s1.1-2.2 3-3.5"/>'
      : '<path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z"/><circle cx="8" cy="8" r="2"/>';
  }

  function checkStrength(pw) {
    const segs = [document.getElementById('s1'),document.getElementById('s2'),document.getElementById('s3'),document.getElementById('s4')];
    const lbl  = document.getElementById('strength-label');
    let score  = 0;
    if (pw.length >= 6)  score++;
    if (pw.length >= 10) score++;
    if (/[A-Z]/.test(pw) && /[0-9]/.test(pw)) score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;
    const colors = ['#f87171','#fbbf24','#6366f1','#22d3a0'];
    const labels = ['Too short','Weak','Good','Strong'];
    segs.forEach((s,i) => s.style.background = i < score ? colors[score-1] : 'rgba(255,255,255,0.07)');
    lbl.textContent = pw.length === 0 ? 'Enter a password' : labels[score-1] || 'Too short';
    lbl.style.color = pw.length === 0 ? 'var(--text3)' : colors[score-1] || colors[0];
  }
</script>

</body>
</html>
