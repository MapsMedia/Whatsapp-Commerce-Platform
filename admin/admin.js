const state = {
  products: [],
  categories: [],
  business: null,
  orders: [],
  orderStats: {total:0,pending:0,confirmed:0,preparing:0,ready:0,completed:0,cancelled:0,value:0},
  editingId: 0
};

const $ = s => document.querySelector(s);

async function api(url, options = {}) {
  const response = await fetch(url, options);
  const data = await response.json().catch(() => ({ success:false, message:"Invalid server response." }));
  if (!response.ok || data.success === false) {
    throw new Error(data.message || "Request failed.");
  }
  return data;
}

function toast(message) {
  const el = $("#adminToast");
  el.textContent = message;
  el.classList.add("show");
  clearTimeout(toast.timer);
  toast.timer = setTimeout(() => el.classList.remove("show"), 2200);
}

function money(value) {
  return `R${Number(value).toFixed(2)}`;
}

async function loadAll() {
  try {
    const [products, categories, business, orders, orderStats] = await Promise.all([
      api("../api/admin.php?action=products"),
      api("../api/admin.php?action=categories"),
      api("../api/admin.php?action=business"),
      api(`../api/admin.php?action=orders${$("#orderFilter")?.value ? `&status=${encodeURIComponent($("#orderFilter").value)}` : ""}`),
      api("../api/admin.php?action=order-stats")
    ]);
    state.products = products.products;
    state.categories = categories.categories;
    state.business = business.business;
    state.orders = orders.orders;
    state.orderStats = orderStats.stats;
    renderAll();
  } catch (error) {
    toast(error.message);
  }
}

function renderAll() {
  renderStats();
  renderProducts();
  renderCategories();
  renderCategorySelect();
  renderSettings();
  renderOrders();
}

function renderStats() {
  $("#statProducts").textContent = state.products.length;
  $("#statAvailable").textContent = state.products.filter(p => Number(p.is_available) === 1).length;
  $("#statCategories").textContent = state.categories.length;
  $("#statPendingOrders").textContent = Number(state.orderStats.pending || 0);
  $("#statOrders").textContent = Number(state.orderStats.total || 0);
  $("#statOrderValue").textContent = money(state.orderStats.value || 0);
}

function renderOrders() {
  const tbody = $("#ordersTable");
  const strip = $("#orderStatusStrip");
  if (!tbody) return;
  const statuses = [
    ["Pending", state.orderStats.pending], ["Confirmed", state.orderStats.confirmed],
    ["Preparing", state.orderStats.preparing], ["Ready", state.orderStats.ready],
    ["Completed", state.orderStats.completed], ["Cancelled", state.orderStats.cancelled]
  ];
  strip.innerHTML = statuses.map(([label,count]) => `<button class="order-chip ${label.toLowerCase()}" data-order-status="${label}"><span>${escapeHtml(label)}</span><b>${Number(count||0)}</b></button>`).join("");
  tbody.innerHTML = state.orders.length ? state.orders.map(o => `
    <tr>
      <td><strong>${escapeHtml(o.order_number)}</strong><br><small>${Number(o.item_count)} item${Number(o.item_count)===1?'':'s'}</small></td>
      <td><strong>${escapeHtml(o.customer_name)}</strong><br><small>${escapeHtml(o.customer_phone)}</small></td>
      <td>${escapeHtml(o.fulfilment)}</td>
      <td>${money(o.subtotal)}</td>
      <td><span class="status status-${o.status.toLowerCase()}">${escapeHtml(o.status)}</span></td>
      <td>${formatDate(o.created_at)}</td>
      <td><button class="small-btn" data-order-id="${o.id}">View</button></td>
    </tr>`).join("") : `<tr><td colspan="7">No orders found.</td></tr>`;
  document.querySelectorAll("[data-order-id]").forEach(btn => btn.addEventListener("click", () => openOrder(Number(btn.dataset.orderId))));
  document.querySelectorAll("[data-order-status]").forEach(btn => btn.addEventListener("click", () => { $("#orderFilter").value = btn.dataset.orderStatus; loadAll(); switchSection("orders"); }));
}

function formatDate(value) {
  const d = new Date(String(value).replace(" ", "T"));
  return Number.isNaN(d.getTime()) ? escapeHtml(value) : d.toLocaleString([], {day:"2-digit", month:"short", year:"numeric", hour:"2-digit", minute:"2-digit"});
}

async function openOrder(id) {
  try {
    const data = await api(`../api/admin.php?action=order&id=${id}`);
    const o = data.order;
    $("#orderDetail").innerHTML = `
      <span class="eyebrow">ORDER</span>
      <h2>${escapeHtml(o.order_number)}</h2>
      <div class="order-summary-grid">
        <div><span>Customer</span><strong>${escapeHtml(o.customer_name)}</strong><small>${escapeHtml(o.customer_phone)}</small></div>
        <div><span>Fulfilment</span><strong>${escapeHtml(o.fulfilment)}</strong><small>${escapeHtml(o.address_notes || "No notes")}</small></div>
        <div><span>Placed</span><strong>${formatDate(o.created_at)}</strong><small>${escapeHtml(o.status)}</small></div>
      </div>
      <div class="order-items-list">${o.items.map(item => `<div><span>${item.quantity} × ${escapeHtml(item.product_name)}</span><strong>${money(item.line_total)}</strong></div>`).join("")}</div>
      <div class="order-total"><span>Total</span><strong>${money(o.subtotal)}</strong></div>
      <div class="order-status-editor"><label>Status<select id="detailOrderStatus"><option>Pending</option><option>Confirmed</option><option>Preparing</option><option>Ready</option><option>Completed</option><option>Cancelled</option></select></label><button class="btn btn-dark" id="saveOrderStatus">Update status</button></div>
      <div class="order-actions"><a class="btn btn-light" target="_blank" rel="noopener" href="https://wa.me/${escapeHtml(String(o.customer_phone).replace(/\D/g,''))}">WhatsApp customer</a></div>
    `;
    $("#detailOrderStatus").value = o.status;
    $("#saveOrderStatus").addEventListener("click", () => updateOrderStatus(o.id));
    $("#orderModal").hidden = false;
  } catch (error) { toast(error.message); }
}

async function updateOrderStatus(id) {
  const status = $("#detailOrderStatus").value;
  try {
    await api("../api/admin.php?action=order", {method:"POST", headers:{"Content-Type":"application/json"}, body:JSON.stringify({id,status})});
    $("#orderModal").hidden = true;
    await loadAll();
    switchSection("orders");
    toast("Order status updated");
  } catch (error) { toast(error.message); }
}

function renderProducts() {
  const tbody = $("#productsTable");

  if (!state.products.length) {
    tbody.innerHTML = `<tr><td colspan="5">No products yet. Add your first product.</td></tr>`;
    return;
  }

  tbody.innerHTML = state.products.map(p => `
    <tr>
      <td>
        <div class="product-cell">
          ${p.image
            ? `<img src="../${escapeHtml(p.image)}" alt="">`
            : `<div class="product-placeholder">${escapeHtml(p.name.slice(0,2).toUpperCase())}</div>`}
          <div><strong>${escapeHtml(p.name)}</strong><br><small>${escapeHtml(p.description || "")}</small></div>
        </div>
      </td>
      <td>${escapeHtml(p.category || "Uncategorised")}</td>
      <td>${money(p.price)}</td>
      <td><span class="status ${Number(p.is_available) ? "on" : "off"}">${Number(p.is_available) ? "Available" : "Hidden"}</span></td>
      <td>
        <div class="table-actions">
          <button class="small-btn" data-edit="${p.id}">Edit</button>
          <button class="small-btn delete" data-delete="${p.id}">Delete</button>
        </div>
      </td>
    </tr>
  `).join("");

  document.querySelectorAll("[data-edit]").forEach(btn =>
    btn.addEventListener("click", () => openProductModal(Number(btn.dataset.edit)))
  );
  document.querySelectorAll("[data-delete]").forEach(btn =>
    btn.addEventListener("click", () => deleteProduct(Number(btn.dataset.delete)))
  );
}

function renderCategories() {
  $("#categoryList").innerHTML = state.categories.length
    ? state.categories.map(c => `<span class="category-pill">${escapeHtml(c.name)}</span>`).join("")
    : `<span class="category-pill">No categories yet</span>`;
}

function renderCategorySelect() {
  $("#productCategory").innerHTML =
    `<option value="">Uncategorised</option>` +
    state.categories.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join("");
}

function renderSettings() {
  if (!state.business) return;
  $("#businessName").value = state.business.name || "";
  $("#businessTagline").value = state.business.tagline || "";
  $("#businessWhatsapp").value = state.business.whatsapp || "";
  $("#businessLocation").value = state.business.location || "";
  $("#businessHours").value = state.business.hours || "";
  $("#deliveryNote").value = state.business.delivery_note || "";
  $("#heroTitle").value = state.business.hero_title || "";
  $("#heroText").value = state.business.hero_text || "";
  $("#primaryColor").value = state.business.primary_color || "#d8ef63";
  $("#primaryHex").value = state.business.primary_color || "#d8ef63";
  $("#secondaryColor").value = state.business.secondary_color || "#171717";
  $("#secondaryHex").value = state.business.secondary_color || "#171717";
  $("#showHero").checked = Number(state.business.show_hero) === 1;
  $("#showCategories").checked = Number(state.business.show_categories) === 1;
  $("#showContact").checked = Number(state.business.show_contact) === 1;
  $("#deliveryEnabled").checked = Number(state.business.delivery_enabled) === 1;
  $("#instagram").value = state.business.instagram || "";
  $("#facebook").value = state.business.facebook || "";
  $("#tiktok").value = state.business.tiktok || "";
  updatePreview();
}

function openProductModal(id = 0) {
  state.editingId = id;
  const product = state.products.find(p => Number(p.id) === id);

  $("#productModalTitle").textContent = product ? "Edit product" : "Add product";
  $("#productId").value = product ? product.id : "";
  $("#productName").value = product?.name || "";
  $("#productPrice").value = product?.price || "";
  $("#productDescription").value = product?.description || "";
  $("#productTag").value = product?.tag || "";
  $("#productAvailable").checked = product ? Number(product.is_available) === 1 : true;
  $("#productCategory").value = product?.category_id || "";
  $("#productImage").value = "";

  $("#productModal").hidden = false;
}

function closeProductModal() {
  $("#productModal").hidden = true;
}

async function saveProduct(event) {
  event.preventDefault();

  const formData = new FormData();
  formData.append("id", $("#productId").value);
  formData.append("name", $("#productName").value.trim());
  formData.append("price", $("#productPrice").value);
  formData.append("description", $("#productDescription").value.trim());
  formData.append("category_id", $("#productCategory").value);
  formData.append("tag", $("#productTag").value.trim());
  formData.append("is_available", $("#productAvailable").checked ? "1" : "0");

  const file = $("#productImage").files[0];
  if (file) formData.append("image", file);

  try {
    await api("../api/admin.php?action=product", { method:"POST", body:formData });
    closeProductModal();
    await loadAll();
    toast(state.editingId ? "Product updated" : "Product added");
  } catch (error) {
    toast(error.message);
  }
}

async function deleteProduct(id) {
  const product = state.products.find(p => Number(p.id) === id);
  if (!product) return;

  if (!confirm(`Delete "${product.name}"? This cannot be undone.`)) return;

  try {
    await api(`../api/admin.php?action=product&id=${id}`, { method:"DELETE" });
    await loadAll();
    toast("Product deleted");
  } catch (error) {
    toast(error.message);
  }
}

async function saveCategory(event) {
  event.preventDefault();

  try {
    await api("../api/admin.php?action=categories", {
      method:"POST",
      headers: {"Content-Type":"application/json"},
      body: JSON.stringify({name: $("#categoryName").value.trim()})
    });
    $("#categoryForm").reset();
    await loadAll();
    toast("Category added");
  } catch (error) {
    toast(error.message);
  }
}

async function saveSettings(event) {
  event.preventDefault();

  const formData = new FormData();
  const fields = {
    name: $("#businessName").value.trim(),
    tagline: $("#businessTagline").value.trim(),
    whatsapp: $("#businessWhatsapp").value.trim(),
    location: $("#businessLocation").value.trim(),
    hours: $("#businessHours").value.trim(),
    delivery_note: $("#deliveryNote").value.trim(),
    hero_title: $("#heroTitle").value.trim(),
    hero_text: $("#heroText").value.trim(),
    primary_color: $("#primaryHex").value.trim(),
    secondary_color: $("#secondaryHex").value.trim(),
    show_hero: $("#showHero").checked ? "1" : "0",
    show_categories: $("#showCategories").checked ? "1" : "0",
    show_contact: $("#showContact").checked ? "1" : "0",
    delivery_enabled: $("#deliveryEnabled").checked ? "1" : "0",
    instagram: $("#instagram").value.trim(),
    facebook: $("#facebook").value.trim(),
    tiktok: $("#tiktok").value.trim()
  };

  Object.entries(fields).forEach(([key, value]) => formData.append(key, value));

  const logo = $("#businessLogo").files[0];
  const heroImage = $("#heroImage").files[0];
  if (logo) formData.append("logo", logo);
  if (heroImage) formData.append("hero_image", heroImage);

  try {
    await api("../api/admin.php?action=business", { method:"POST", body:formData });
    await loadAll();
    $("#businessLogo").value = "";
    $("#heroImage").value = "";
    toast("Storefront updated");
  } catch (error) {
    toast(error.message);
  }
}

function updatePreview() {
  const name = $("#businessName").value.trim() || "Urban Glow";
  const tagline = $("#businessTagline").value.trim() || "Beauty & Care";
  const heroTitle = $("#heroTitle").value.trim() || "Beauty, care & everyday essentials.";
  const heroText = $("#heroText").value.trim() || "Choose your favourites and send your order straight to WhatsApp.";
  const primary = $("#primaryHex").value.trim() || "#d8ef63";
  const secondary = $("#secondaryHex").value.trim() || "#171717";

  $("#previewName").textContent = name;
  $("#previewFooterName").textContent = name;
  $("#previewFooterTagline").textContent = tagline;
  $("#previewHeroTitle").textContent = heroTitle;
  $("#previewHeroText").textContent = heroText;
  $("#storePreview").style.setProperty("--preview-primary", primary);
  $("#storePreview").style.setProperty("--preview-secondary", secondary);

  $("#previewHero").hidden = !$("#showHero").checked;
  $("#previewContact").hidden = !$("#showContact").checked;

  const logoFile = $("#businessLogo").files[0];
  const heroFile = $("#heroImage").files[0];

  if (logoFile) {
    const reader = new FileReader();
    reader.onload = e => $("#previewLogo").innerHTML = `<img src="${e.target.result}" alt="">`;
    reader.readAsDataURL(logoFile);
  } else if (state.business?.logo) {
    $("#previewLogo").innerHTML = `<img src="../${escapeHtml(state.business.logo)}" alt="">`;
  } else {
    $("#previewLogo").textContent = name.slice(0,2).toUpperCase();
  }

  if (heroFile) {
    const reader = new FileReader();
    reader.onload = e => $("#previewHeroImage").style.backgroundImage = `url("${e.target.result}")`;
    reader.readAsDataURL(heroFile);
  } else if (state.business?.hero_image) {
    $("#previewHeroImage").style.backgroundImage = `url("../${escapeHtml(state.business.hero_image)}")`;
  } else {
    $("#previewHeroImage").style.backgroundImage = "";
  }
}

function bindPreviewInputs() {
  [
    "#businessName","#businessTagline","#heroTitle","#heroText",
    "#showHero","#showCategories","#showContact","#businessLogo","#heroImage"
  ].forEach(selector => $(selector).addEventListener("input", updatePreview));

  const syncColors = (source, target) => {
    $(source).addEventListener("input", () => {
      $(target).value = $(source).value;
      updatePreview();
    });
  };
  syncColors("#primaryColor", "#primaryHex");
  syncColors("#secondaryColor", "#secondaryHex");

  $("#primaryHex").addEventListener("input", () => {
    if (/^#[0-9a-fA-F]{6}$/.test($("#primaryHex").value)) {
      $("#primaryColor").value = $("#primaryHex").value;
      updatePreview();
    }
  });
  $("#secondaryHex").addEventListener("input", () => {
    if (/^#[0-9a-fA-F]{6}$/.test($("#secondaryHex").value)) {
      $("#secondaryColor").value = $("#secondaryHex").value;
      updatePreview();
    }
  });
}

function switchSection(name) {
  document.querySelectorAll(".admin-section").forEach(s => s.classList.remove("active"));
  document.querySelectorAll(".nav-btn").forEach(b => b.classList.remove("active"));

  $(`#section-${name}`).classList.add("active");
  document.querySelector(`[data-section="${name}"]`)?.classList.add("active");

  const titles = {
    dashboard: "Store overview",
    products: "Products",
    categories: "Categories",
    settings: "Store settings",
    orders: "Orders"
  };
  $("#pageTitle").textContent = titles[name] || "Store overview";
  window.scrollTo({top:0, behavior:"smooth"});
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, char => ({
    "&":"&amp;", "<":"&lt;", ">":"&gt;", '"':"&quot;", "'":"&#039;"
  }[char]));
}

document.querySelectorAll(".nav-btn").forEach(btn =>
  btn.addEventListener("click", () => switchSection(btn.dataset.section))
);
document.querySelectorAll("[data-go]").forEach(btn =>
  btn.addEventListener("click", () => switchSection(btn.dataset.go))
);
$("#newProductBtn").addEventListener("click", () => openProductModal());
$("#closeProductModal").addEventListener("click", closeProductModal);
$("#cancelProductBtn").addEventListener("click", closeProductModal);
$("#productForm").addEventListener("submit", saveProduct);
$("#categoryForm").addEventListener("submit", saveCategory);
$("#settingsForm").addEventListener("submit", saveSettings);

$("#productModal").addEventListener("click", e => {
  if (e.target === $("#productModal")) closeProductModal();
});

$("#orderFilter").addEventListener("change", loadAll);
$("#closeOrderModal").addEventListener("click", () => $("#orderModal").hidden = true);
$("#orderModal").addEventListener("click", e => { if (e.target === $("#orderModal")) $("#orderModal").hidden = true; });
bindPreviewInputs();

loadAll();
