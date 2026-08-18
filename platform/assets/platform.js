const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
let selectedBusiness = null;

async function api(action, options = {}) {
  const response = await fetch(`api.php?action=${encodeURIComponent(action)}`, {
    headers: {'Content-Type':'application/json', ...(options.headers || {})},
    ...options
  });
  const data = await response.json();
  if (!response.ok || data.success === false) throw new Error(data.message || 'Request failed.');
  return data;
}

function money(n) {
  return new Intl.NumberFormat('en-ZA', {style:'currency', currency:'ZAR', maximumFractionDigits:2}).format(Number(n || 0));
}
function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
}
function fmtDate(v) {
  if (!v) return '—';
  return new Date(v.replace(' ', 'T')).toLocaleString('en-ZA', {dateStyle:'medium'});
}

async function loadPlans() {
  const d = await api('plans');
  $('#planCards').innerHTML = d.plans.map(p => `
    <div class="plan-card">
      <div>
        <span class="plan-pill plan-${esc(p.plan_key)}">${esc(p.name)}</span>
        <h3>${money(p.monthly_price)} <small>/ month</small></h3>
        <p>${esc(p.description)}</p>
      </div>
      <ul>
        <li>${p.max_products === null ? 'Unlimited' : esc(p.max_products)} products</li>
        <li>${p.analytics_enabled ? 'Analytics included' : 'Basic analytics'}</li>
        <li>${p.custom_branding_enabled ? 'Custom branding' : 'Standard branding'}</li>
        <li>${p.priority_support_enabled ? 'Priority support' : 'Standard support'}</li>
      </ul>
    </div>
  `).join('');
}

async function loadOverview() {
  const d = await api('overview');
  $('#statBusinesses').textContent = d.stats.businesses;
  $('#statActive').textContent = d.stats.active;
  $('#statToday').textContent = d.stats.orders_today;
  $('#statGMV').textContent = money(d.stats.gmv);
  $('#statSubscriptionValue').textContent = money(d.stats.subscription_value);

  const total = Math.max(d.stats.businesses, 1);
  $('#statusBars').innerHTML = `
    <div class="status-row"><span>Active</span><div class="bar"><i style="width:${d.stats.active/total*100}%"></i></div><strong>${d.stats.active}</strong></div>
    <div class="status-row"><span>Suspended</span><div class="bar"><i style="width:${d.stats.suspended/total*100}%"></i></div><strong>${d.stats.suspended}</strong></div>
  `;
  $('#planList').innerHTML = Object.entries(d.plans).map(([plan,count]) =>
    `<div class="plan-row"><span class="plan-pill plan-${plan}">${plan}</span><strong>${count}</strong></div>`
  ).join('');
}

async function loadBusinesses() {
  const params = new URLSearchParams({
    q: $('#businessSearch').value.trim(),
    status: $('#statusFilter').value,
    plan: $('#planFilter').value
  });
  const d = await api(`businesses&${params.toString()}`);
  $('#businessRows').innerHTML = d.businesses.length ? d.businesses.map(b => `
    <tr>
      <td><strong>${esc(b.name)}</strong><small>${esc(b.slug)}</small></td>
      <td>${esc(b.owner_email || '—')}</td>
      <td><span class="status-pill status-${esc(b.status)}">${esc(b.status)}</span></td>
      <td><span class="plan-pill plan-${esc(b.plan)}">${esc(b.plan)}</span></td>
      <td>${fmtDate(b.created_at)}</td>
      <td><button class="action-btn" data-business="${b.id}">Manage</button></td>
    </tr>
  `).join('') : `<tr><td colspan="6">No businesses found.</td></tr>`;

  $$('#businessRows [data-business]').forEach(btn => {
    btn.addEventListener('click', () => openBusiness(Number(btn.dataset.business)));
  });
}

async function loadActivity() {
  const d = await api('activity&limit=50');
  $('#activityList').innerHTML = d.activity.length ? d.activity.map(a => `
    <div class="activity-item">
      <span class="activity-action">${esc(a.action)}</span>
      <span>${esc(a.business_name || 'Platform')} ${a.details ? '— ' + esc(a.details) : ''}</span>
      <span class="activity-time">${esc(a.created_at)}</span>
    </div>
  `).join('') : '<div class="activity-item">No activity yet.</div>';
}

async function openBusiness(id) {
  const d = await api(`business&id=${id}`);
  selectedBusiness = d.business;
  $('#modalBusinessName').textContent = selectedBusiness.name;
  $('#businessDetails').innerHTML = [
    ['Owner email', selectedBusiness.owner_email || '—'],
    ['WhatsApp', selectedBusiness.whatsapp || '—'],
    ['Slug', selectedBusiness.slug || '—'],
    ['Products', selectedBusiness.product_count],
    ['Orders', selectedBusiness.order_count],
    ['GMV', money(selectedBusiness.gmv)],
    ['Created', fmtDate(selectedBusiness.created_at)],
    ['Status', selectedBusiness.status]
  ].map(([label,value]) => `<div><span>${esc(label)}</span><strong>${esc(value)}</strong></div>`).join('');

  $('#toggleStatus').textContent = selectedBusiness.status === 'active' ? 'Suspend store' : 'Activate store';
  $('#businessPlan').value = selectedBusiness.plan;
  try {
    const sub = await api(`subscription&business_id=${selectedBusiness.id}`);
    $('#modalSubscription').innerHTML = sub.subscription
      ? `<strong>Subscription:</strong> ${esc(sub.subscription.plan_name)} · ${money(sub.subscription.monthly_price)}/month · ${esc(sub.subscription.status)} · Renews ${esc(sub.subscription.renews_at || '—')}`
      : '<strong>Subscription:</strong> No subscription record yet. A Free plan will be created when needed.';
  } catch (e) {
    $('#modalSubscription').textContent = 'Subscription data unavailable.';
  }
  try {
    const e = await api(`entitlements&business_id=${selectedBusiness.id}`);
    const p = e.plan || {};
    const u = e.usage || {};
    const productLimit = p.max_products === null ? 'Unlimited' : `${u.products} / ${p.max_products}`;
    const categoryLimit = p.max_categories === null ? 'Unlimited' : `${u.categories} / ${p.max_categories}`;
    $('#modalEntitlements').innerHTML = `
      <div class="entitlement-head"><span class="eyebrow">PLAN USAGE</span><strong>${esc(p.plan_key || selectedBusiness.plan)}</strong></div>
      <div class="usage-line"><span>Products</span><b>${esc(productLimit)}</b></div>
      <div class="usage-line"><span>Categories</span><b>${esc(categoryLimit)}</b></div>
      <div class="feature-grid">
        <span class="${p.analytics_enabled ? 'on':'off'}">Analytics</span>
        <span class="${p.custom_branding_enabled ? 'on':'off'}">Custom branding</span>
        <span class="${p.advanced_store_builder_enabled ? 'on':'off'}">Advanced builder</span>
        <span class="${p.priority_support_enabled ? 'on':'off'}">Priority support</span>
      </div>`;
  } catch (e) {
    $('#modalEntitlements').textContent = 'Plan usage unavailable.';
  }
  $('#businessModal').hidden = false;
}

async function changeStatus() {
  if (!selectedBusiness) return;
  const next = selectedBusiness.status === 'active' ? 'suspended' : 'active';
  if (!confirm(`${next === 'suspended' ? 'Suspend' : 'Activate'} ${selectedBusiness.name}?`)) return;
  await api('business_status', {
    method:'POST',
    body:JSON.stringify({business_id:selectedBusiness.id,status:next})
  });
  $('#businessModal').hidden = true;
  await Promise.all([loadOverview(), loadBusinesses(), loadActivity()]);
}

async function changePlan() {
  if (!selectedBusiness) return;
  const plan = $('#businessPlan').value;
  if (plan === selectedBusiness.plan) return;
  await api('assign_plan', {
    method:'POST',
    body:JSON.stringify({business_id:selectedBusiness.id,plan})
  });
  selectedBusiness.plan = plan;
  await Promise.all([loadOverview(), loadBusinesses(), loadActivity()]);
}

function bind() {
  $$('.nav-item').forEach(btn => btn.addEventListener('click', () => {
    $$('.nav-item').forEach(x => x.classList.remove('active'));
    $$('.view').forEach(x => x.classList.remove('active'));
    btn.classList.add('active');
    $(`#view-${btn.dataset.view}`).classList.add('active');
    const titles = {overview:'Platform overview',businesses:'Business management',activity:'Platform activity'};
    $('#pageTitle').textContent = titles[btn.dataset.view];
    if (btn.dataset.view === 'businesses') loadBusinesses().catch(e => alert(e.message));
    if (btn.dataset.view === 'activity') loadActivity().catch(e => alert(e.message));
  });

  $('#refreshBusinesses').addEventListener('click', () => loadBusinesses().catch(e => alert(e.message)));
  $('#businessSearch').addEventListener('input', () => loadBusinesses().catch(()=>{}));
  $('#statusFilter').addEventListener('change', () => loadBusinesses().catch(e => alert(e.message)));
  $('#planFilter').addEventListener('change', () => loadBusinesses().catch(e => alert(e.message)));
  $('#toggleStatus').addEventListener('click', () => changeStatus().catch(e => alert(e.message)));
  $('#businessPlan').addEventListener('change', () => changePlan().catch(e => alert(e.message)));
  $$('[data-close]').forEach(el => el.addEventListener('click', () => $('#businessModal').hidden = true));
}

(async function init() {
  bind();
  try { await Promise.all([loadOverview(), loadPlans()]); } catch (e) { alert(e.message); }
})();
