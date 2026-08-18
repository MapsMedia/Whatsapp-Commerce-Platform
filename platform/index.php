<?php
require_once __DIR__ . '/../config/platform.php';
platform_admin_required();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Platform Dashboard</title>
<link rel="stylesheet" href="assets/platform.css">
</head>
<body>
<div class="platform-shell">
  <aside class="platform-sidebar">
    <div class="side-brand"><div class="platform-mark">WS</div><div><strong>WhatsApp Store</strong><small>Platform</small></div></div>
    <nav>
      <button class="nav-item active" data-view="overview">Overview</button>
      <button class="nav-item" data-view="businesses">Businesses</button>
      <button class="nav-item" data-view="activity">Activity</button>
    </nav>
    <div class="side-bottom">
      <span><?= htmlspecialchars($_SESSION['platform_admin_name'] ?? 'Platform Owner') ?></span>
      <a href="logout.php">Sign out</a>
    </div>
  </aside>

  <main class="platform-main">
    <header class="platform-header">
      <div>
        <span class="eyebrow">CONTROL CENTER</span>
        <h1 id="pageTitle">Platform overview</h1>
      </div>
      <div class="header-actions">
        <a class="ghost-btn" href="../index.php" target="_blank">View storefront</a>
      </div>
    </header>

    <section class="view active" id="view-overview">
      <div class="stat-grid">
        <article class="stat-card"><span>Total businesses</span><strong id="statBusinesses">—</strong></article>
        <article class="stat-card"><span>Active stores</span><strong id="statActive">—</strong></article>
        <article class="stat-card"><span>Orders today</span><strong id="statToday">—</strong></article>
        <article class="stat-card"><span>Platform GMV</span><strong id="statGMV">—</strong></article>
<article class="stat-card"><span>Plan value / month*</span><strong id="statSubscriptionValue">—</strong></article>
      </div>
      
      <section class="panel" id="planManagement">
        <div class="panel-heading"><div><span class="eyebrow">MONETISATION ARCHITECTURE</span><h2>Subscription plans</h2></div></div>
        <div class="plan-cards" id="planCards"></div>
        <div class="panel-note">*Plan value is a configured monthly value, not collected revenue. Payment processing is intentionally disabled in V1.7.</div>
      </section>
<div class="dashboard-grid">
        <section class="panel">
          <div class="panel-heading"><div><span class="eyebrow">STORE STATUS</span><h2>Business health</h2></div></div>
          <div class="status-bars" id="statusBars"></div>
        </section>
        <section class="panel">
          <div class="panel-heading"><div><span class="eyebrow">PLANS</span><h2>Plan distribution</h2></div></div>
          <div class="plan-list" id="planList"></div>
        </section>
      </div>
    </section>

    <section class="view" id="view-businesses">
      <div class="toolbar">
        <input id="businessSearch" placeholder="Search businesses, slugs or owners…">
        <select id="statusFilter"><option value="">All statuses</option><option value="active">Active</option><option value="suspended">Suspended</option></select>
        <select id="planFilter"><option value="">All plans</option><option value="free">Free</option><option value="pro">Pro</option><option value="premium">Premium</option></select>
        <button class="primary-btn compact" id="refreshBusinesses">Refresh</button>
      </div>
      <section class="panel table-panel">
        <div class="table-scroll">
          <table>
            <thead><tr><th>Business</th><th>Owner</th><th>Status</th><th>Plan</th><th>Created</th><th></th></tr></thead>
            <tbody id="businessRows"></tbody>
          </table>
        </div>
      </section>
    </section>

    <section class="view" id="view-activity">
      <section class="panel">
        <div class="panel-heading"><div><span class="eyebrow">AUDIT LOG</span><h2>Platform activity</h2></div></div>
        <div id="activityList" class="activity-list"></div>
      </section>
    </section>
  </main>
</div>

<div class="modal" id="businessModal" hidden>
  <div class="modal-backdrop" data-close></div>
  <div class="modal-card">
    <button class="modal-close" data-close>×</button>
    <span class="eyebrow">BUSINESS PROFILE</span>
    <h2 id="modalBusinessName">Business</h2>
    <div class="detail-grid" id="businessDetails"></div>
    <div class="subscription-summary" id="modalSubscription">Loading subscription…</div>
<div class="entitlement-box" id="modalEntitlements">Loading plan limits…</div>
    <div class="modal-actions">
      <button id="toggleStatus" class="primary-btn"></button>
      <label class="inline-select">Plan<select id="businessPlan"><option value="free">Free</option><option value="pro">Pro</option><option value="premium">Premium</option></select></label>
    </div>
  </div>
</div>
<script src="assets/platform.js"></script>
</body>
</html>
