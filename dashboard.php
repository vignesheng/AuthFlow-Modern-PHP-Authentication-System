<?php
require_once 'config.php';

// Protect this page — must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$fullname = htmlspecialchars($_SESSION['fullname']);
$email    = htmlspecialchars($_SESSION['email']);

// Get user join date
$db   = getDB();
$stmt = $db->prepare("SELECT created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user   = $result->fetch_assoc();
$joined = date('d M Y', strtotime($user['created_at']));
$stmt->close();
$db->close();

$hour     = (int)date('H');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard — AuthFlow</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --bg:       #080a10;
      --surface:  #0f1218;
      --card:     #151922;
      --card2:    #1a1f2e;
      --line:     rgba(255,255,255,0.06);
      --line2:    rgba(255,255,255,0.11);
      --text:     #e2e5ef;
      --text2:    #7a7f96;
      --text3:    #3d4158;
      --accent:   #6366f1;
      --glow:     rgba(99,102,241,0.15);
      --green:    #22d3a0;
      --green-bg: rgba(34,211,160,0.08);
      --amber:    #fbbf24;
      --amber-bg: rgba(251,191,36,0.08);
      --red:      #f87171;
      --purple:   #a78bfa;
      --r:        10px;
      --r-lg:     16px;
      --r-xl:     22px;
    }

    html { scroll-behavior: smooth; }

    body {
      font-family: 'Sora', sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      overflow-x: hidden;
    }

    body::before {
      content: '';
      position: fixed; inset: 0;
      background-image:
        linear-gradient(var(--line) 1px, transparent 1px),
        linear-gradient(90deg, var(--line) 1px, transparent 1px);
      background-size: 44px 44px;
      pointer-events: none;
      z-index: 0;
    }

    /* top glow */
    .glow-top {
      position: fixed;
      top: -250px; left: 50%;
      transform: translateX(-50%);
      width: 900px; height: 500px;
      background: radial-gradient(ellipse, rgba(99,102,241,0.1) 0%, transparent 65%);
      pointer-events: none;
      z-index: 0;
    }

    /* ── Navbar ── */
    .navbar {
      position: sticky; top: 0;
      z-index: 50;
      background: rgba(8,10,16,0.85);
      backdrop-filter: blur(16px);
      border-bottom: 1px solid var(--line2);
      padding: 0 2rem;
      height: 60px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .nav-logo {
      display: flex; align-items: center; gap: 10px;
      font-size: 16px; font-weight: 700;
      letter-spacing: -0.3px;
    }
    .nav-logo-icon {
      width: 32px; height: 32px;
      background: linear-gradient(135deg, var(--accent), var(--green));
      border-radius: 9px;
      display: flex; align-items: center; justify-content: center;
      font-size: 14px;
    }

    .nav-right { display: flex; align-items: center; gap: 12px; }

    .nav-user {
      display: flex; align-items: center; gap: 8px;
      background: var(--card);
      border: 1px solid var(--line2);
      border-radius: 20px;
      padding: 5px 14px 5px 5px;
      font-size: 13px;
      font-weight: 500;
      color: var(--text2);
    }
    .nav-avatar {
      width: 28px; height: 28px;
      background: linear-gradient(135deg, var(--accent), var(--purple));
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 12px;
      font-weight: 700;
      color: #fff;
    }

    .logout-btn {
      padding: 7px 16px;
      background: transparent;
      border: 1px solid var(--line2);
      border-radius: 20px;
      color: var(--text2);
      font-size: 13px;
      font-weight: 500;
      font-family: 'Sora', sans-serif;
      cursor: pointer;
      text-decoration: none;
      transition: all .18s;
      display: flex; align-items: center; gap: 6px;
    }
    .logout-btn:hover { border-color: var(--red); color: var(--red); }
    .logout-btn svg { width: 14px; height: 14px; stroke: currentColor; stroke-width: 2; fill: none; }

    /* ── Page ── */
    .page {
      position: relative; z-index: 1;
      max-width: 900px;
      margin: 0 auto;
      padding: 3rem 1.5rem 5rem;
    }

    /* ── Hero welcome ── */
    .hero {
      margin-bottom: 2.5rem;
      animation: fadeUp .5s ease both;
    }
    .greeting-line {
      font-size: 13px;
      font-weight: 500;
      color: var(--accent);
      text-transform: uppercase;
      letter-spacing: 1.2px;
      margin-bottom: 8px;
      display: flex; align-items: center; gap: 8px;
    }
    .greeting-dot {
      width: 6px; height: 6px;
      border-radius: 50%;
      background: var(--green);
      animation: blink 2s ease-in-out infinite;
    }
    @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

    .hero h1 {
      font-size: clamp(26px, 5vw, 38px);
      font-weight: 700;
      letter-spacing: -0.8px;
      line-height: 1.15;
      margin-bottom: 10px;
    }
    .hero h1 span {
      background: linear-gradient(90deg, var(--accent), var(--green));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .hero p { font-size: 15px; color: var(--text2); max-width: 480px; line-height: 1.6; }

    /* ── Stats row ── */
    .stats {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin-bottom: 2rem;
      animation: fadeUp .5s .08s ease both;
    }

    .stat-card {
      background: var(--card);
      border: 1px solid var(--line2);
      border-radius: var(--r-lg);
      padding: 20px;
      position: relative;
      overflow: hidden;
      transition: border-color .2s, transform .2s;
    }
    .stat-card:hover { border-color: rgba(255,255,255,0.18); transform: translateY(-2px); }
    .stat-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 2px;
    }
    .sc-1::before { background: linear-gradient(90deg, var(--accent), var(--purple)); }
    .sc-2::before { background: linear-gradient(90deg, var(--green), #06b6d4); }
    .sc-3::before { background: linear-gradient(90deg, var(--amber), var(--red)); }

    .stat-icon {
      width: 36px; height: 36px;
      border-radius: var(--r);
      display: flex; align-items: center; justify-content: center;
      font-size: 16px;
      margin-bottom: 14px;
    }
    .sc-1 .stat-icon { background: rgba(99,102,241,0.12); }
    .sc-2 .stat-icon { background: var(--green-bg); }
    .sc-3 .stat-icon { background: var(--amber-bg); }

    .stat-val { font-size: 22px; font-weight: 700; letter-spacing: -0.5px; margin-bottom: 3px; }
    .sc-1 .stat-val { color: var(--accent); }
    .sc-2 .stat-val { color: var(--green); }
    .sc-3 .stat-val { color: var(--amber); }

    .stat-lbl { font-size: 12px; color: var(--text2); font-weight: 500; }

    /* ── Profile card + info row ── */
    .two-col {
      display: grid;
      grid-template-columns: 1fr 1.4fr;
      gap: 12px;
      margin-bottom: 2rem;
      animation: fadeUp .5s .16s ease both;
    }

    .info-card {
      background: var(--card);
      border: 1px solid var(--line2);
      border-radius: var(--r-lg);
      padding: 1.5rem;
    }

    .card-label {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 1px;
      text-transform: uppercase;
      color: var(--text3);
      margin-bottom: 1.25rem;
    }

    .profile-center { text-align: center; }
    .profile-avatar {
      width: 72px; height: 72px;
      background: linear-gradient(135deg, var(--accent), var(--purple));
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 28px;
      font-weight: 700;
      color: #fff;
      margin: 0 auto 14px;
      box-shadow: 0 0 0 4px rgba(99,102,241,0.15), 0 0 0 8px rgba(99,102,241,0.05);
    }
    .profile-name { font-size: 17px; font-weight: 700; letter-spacing: -0.3px; margin-bottom: 4px; }
    .profile-email { font-size: 13px; color: var(--text2); margin-bottom: 14px; }
    .profile-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: var(--green-bg);
      border: 1px solid rgba(34,211,160,0.2);
      color: var(--green);
      font-size: 12px;
      font-weight: 600;
      padding: 4px 12px;
      border-radius: 20px;
    }
    .badge-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--green); animation: blink 2s infinite; }

    .info-row {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .info-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px 14px;
      background: var(--surface);
      border: 1px solid var(--line2);
      border-radius: var(--r);
    }
    .info-key { font-size: 12px; color: var(--text2); font-weight: 500; }
    .info-val {
      font-size: 13px;
      font-weight: 600;
      color: var(--text);
      font-family: 'DM Mono', monospace;
    }

    /* ── Quick links ── */
    .quick-links {
      animation: fadeUp .5s .24s ease both;
    }
    .section-title {
      font-size: 14px;
      font-weight: 700;
      color: var(--text2);
      text-transform: uppercase;
      letter-spacing: 0.8px;
      margin-bottom: 12px;
    }
    .links-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
    }
    .link-card {
      background: var(--card);
      border: 1px solid var(--line2);
      border-radius: var(--r-lg);
      padding: 18px 16px;
      cursor: pointer;
      transition: border-color .2s, transform .15s;
      text-decoration: none;
      display: block;
    }
    .link-card:hover { border-color: rgba(255,255,255,0.2); transform: translateY(-2px); }
    .link-icon {
      width: 38px; height: 38px;
      border-radius: var(--r);
      display: flex; align-items: center; justify-content: center;
      font-size: 18px;
      margin-bottom: 12px;
    }
    .lc-1 .link-icon { background: rgba(99,102,241,0.1); }
    .lc-2 .link-icon { background: var(--green-bg); }
    .lc-3 .link-icon { background: var(--amber-bg); }
    .link-name { font-size: 14px; font-weight: 600; margin-bottom: 4px; }
    .link-desc { font-size: 12px; color: var(--text2); line-height: 1.5; }

    /* ── animations ── */
    @keyframes fadeUp {
      from { opacity:0; transform:translateY(16px); }
      to   { opacity:1; transform:translateY(0); }
    }

    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: var(--bg); }
    ::-webkit-scrollbar-thumb { background: var(--card2); border-radius: 6px; }

    @media (max-width: 640px) {
      .stats     { grid-template-columns: 1fr 1fr; }
      .two-col   { grid-template-columns: 1fr; }
      .links-grid{ grid-template-columns: 1fr; }
      .navbar    { padding: 0 1rem; }
      .nav-user span { display: none; }
    }
  </style>
</head>
<body>

<div class="glow-top"></div>

<!-- Navbar -->
<nav class="navbar">
  <div class="nav-logo">
    <div class="nav-logo-icon">◈</div>
    AuthFlow
  </div>
  <div class="nav-right">
    <div class="nav-user">
      <div class="nav-avatar"><?= strtoupper(substr($fullname, 0, 1)) ?></div>
      <span><?= $fullname ?></span>
    </div>
    <a href="logout.php" class="logout-btn">
      <svg viewBox="0 0 16 16"><path d="M10 3h3a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1h-3"/><polyline points="7,11 11,8 7,5"/><line x1="1" y1="8" x2="11" y2="8"/></svg>
      Logout
    </a>
  </div>
</nav>

<div class="page">

  <!-- Hero -->
  <div class="hero">
    <div class="greeting-line">
      <span class="greeting-dot"></span>
      Active Session
    </div>
    <h1><?= $greeting ?>, <span><?= explode(' ', $fullname)[0] ?></span> 👋</h1>
    <p>You're successfully logged in. Your account is active and everything is set up for you.</p>
  </div>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-card sc-1">
      <div class="stat-icon">◈</div>
      <div class="stat-val">Active</div>
      <div class="stat-lbl">Account Status</div>
    </div>
    <div class="stat-card sc-2">
      <div class="stat-icon">✓</div>
      <div class="stat-val">Verified</div>
      <div class="stat-lbl">Email Status</div>
    </div>
    <div class="stat-card sc-3">
      <div class="stat-icon">⏱</div>
      <div class="stat-val"><?= date('h:i A') ?></div>
      <div class="stat-lbl">Login Time</div>
    </div>
  </div>

  <!-- Profile + Info -->
  <div class="two-col">

    <div class="info-card profile-center">
      <div class="card-label">Your Profile</div>
      <div class="profile-avatar"><?= strtoupper(substr($fullname, 0, 1)) ?></div>
      <div class="profile-name"><?= $fullname ?></div>
      <div class="profile-email"><?= $email ?></div>
      <div class="profile-badge">
        <span class="badge-dot"></span> Logged In
      </div>
    </div>

    <div class="info-card">
      <div class="card-label">Account Details</div>
      <div class="info-row">
        <div class="info-item">
          <span class="info-key">Full Name</span>
          <span class="info-val"><?= $fullname ?></span>
        </div>
        <div class="info-item">
          <span class="info-key">Email</span>
          <span class="info-val" style="font-size:12px"><?= $email ?></span>
        </div>
        <div class="info-item">
          <span class="info-key">Member Since</span>
          <span class="info-val"><?= $joined ?></span>
        </div>
        <div class="info-item">
          <span class="info-key">User ID</span>
          <span class="info-val">#<?= str_pad($_SESSION['user_id'], 4, '0', STR_PAD_LEFT) ?></span>
        </div>
        <div class="info-item">
          <span class="info-key">Today</span>
          <span class="info-val"><?= date('d M Y') ?></span>
        </div>
      </div>
    </div>

  </div>

  <!-- Quick Links -->
  <div class="quick-links">
    <div class="section-title">Quick Actions</div>
    <div class="links-grid">
      <div class="link-card lc-1">
        <div class="link-icon">◎</div>
        <div class="link-name">My Profile</div>
        <div class="link-desc">View and manage your account settings</div>
      </div>
      <div class="link-card lc-2">
        <div class="link-icon">✦</div>
        <div class="link-name">Task Manager</div>
        <div class="link-desc">Manage your daily tasks and goals</div>
      </div>
      <div class="link-card lc-3">
        <div class="link-icon">⚙</div>
        <div class="link-name">Settings</div>
        <div class="link-desc">Preferences and security options</div>
      </div>
    </div>
  </div>

</div>

</body>
</html>
