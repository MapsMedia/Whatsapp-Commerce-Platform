// ============================================================
// WHATSAPP STORE - VERSION 1.4
// Product and business data now comes from PHP/MySQL.
// The cart remains client-side for a simple first backend version.
// ============================================================

let STORE = {
  name: "Store",
  tagline: "",
  logo: "",
  whatsapp: "",
  currency: "R",
  location: "",
  hours: "",
  delivery_enabled: true,
  delivery_note: ""
};

let PRODUCTS = [];
let cart = JSON.parse(localStorage.getItem("whatsappStoreCart") || "[]");
let activeCategory = "All";
let searchTerm = "";

const $ = selector => document.querySelector(selector);
const money = value => `${STORE.currency}${Number(value).toFixed(2)}`;

async function loadStore() {
  try {
    const storeSlug = new URLSearchParams(location.search).get('store') || 'urban-glow';
    const response = await fetch(`api/products.php?store=${encodeURIComponent(storeSlug)}`, {cache:'no-store'});
    const data = await response.json();

    if (!response.ok || !data.success) throw new Error(data.message || "Store unavailable.");

    STORE = data.store;
    PRODUCTS = data.products.map(p => ({
      ...p,
      id: Number(p.id),
      price: Number(p.price),
      image: p.image || "",
      category: p.category || "Uncategorised",
      is_available: Number(p.is_available)
    }));

    // Remove deleted/hidden products from the current cart.
    cart = cart.filter(item => PRODUCTS.some(p => p.id === item.id));
    saveCart();

    applyStoreBranding();
    applyStoreTheme();
    renderCategories();
    renderProducts();
    renderCart();
  } catch (error) {
    $("#productGrid").innerHTML = `<div class="store-error"><strong>Store temporarily unavailable.</strong><span>${escapeHtml(error.message)}</span></div>`;
  }
}

function saveCart() {
  localStorage.setItem("whatsappStoreCart", JSON.stringify(cart));
}

function getProduct(id) {
  return PRODUCTS.find(p => p.id === id);
}

function cartQuantity() {
  return cart.reduce((total, item) => total + item.quantity, 0);
}

function cartSubtotal() {
  return cart.reduce((total, item) => {
    const product = getProduct(item.id);
    return total + (product ? product.price * item.quantity : 0);
  }, 0);
}

function applyStoreTheme() {
  const root = document.documentElement;
  root.style.setProperty("--brand-primary", STORE.primary_color || "#d8ef63");
  root.style.setProperty("--brand-secondary", STORE.secondary_color || "#171717");

  const hero = $(".hero");
  const categories = $(".category-section");
  const contact = $(".contact-section");

  if (hero) hero.hidden = Number(STORE.show_hero) !== 1;
  if (categories) categories.hidden = Number(STORE.show_categories) !== 1;
  if (contact) contact.hidden = Number(STORE.show_contact) !== 1;

  const heroTitle = $(".hero-title");
  const heroText = $(".hero-text");
  if (heroTitle) heroTitle.textContent = STORE.hero_title || "Beauty, care & everyday essentials.";
  if (heroText) heroText.textContent = STORE.hero_text || "Choose your favourites and send your order straight to WhatsApp.";

  const heroImage = $(".hero-image");
  if (heroImage && STORE.hero_image) {
    heroImage.style.backgroundImage = `url("${escapeHtml(STORE.hero_image)}")`;
    heroImage.classList.add("has-custom-image");
  }

  document.querySelectorAll(".brand-mark,.add-btn,.checkout-btn,.category-btn.active").forEach(el => {
    el.style.setProperty("--brand-primary", STORE.primary_color || "#d8ef63");
    el.style.setProperty("--brand-secondary", STORE.secondary_color || "#171717");
  });

  const social = $(".social-links");
  if (social) {
    const links = [
      ["instagram", STORE.instagram, "Instagram"],
      ["facebook", STORE.facebook, "Facebook"],
      ["tiktok", STORE.tiktok, "TikTok"]
    ].filter(x => x[1]);

    social.innerHTML = links.map(([key,url,label]) =>
      `<a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">${label}</a>`
    ).join("");
    social.hidden = links.length === 0;
  }
}

function applyStoreBranding() {
  document.title = `${STORE.name} | WhatsApp Shop`;

  const brand = $(".brand");
  const mark = STORE.logo
    ? `<img class="brand-image" src="${escapeHtml(STORE.logo)}" alt="${escapeHtml(STORE.name)} logo">`
    : `<span class="brand-mark">${escapeHtml((STORE.name || "ST").slice(0,2).toUpperCase())}</span>`;

  brand.innerHTML = `${mark}<span><strong>${escapeHtml(STORE.name)}</strong><small>${escapeHtml(STORE.tagline || "WhatsApp Store")}</small></span>`;

  $(".hero-card-bottom small").textContent = STORE.tagline || "Featured collection";
  $(".footer-inner strong").textContent = STORE.name;
  $(".footer-inner span").textContent = STORE.tagline || "WhatsApp Store";

  const details = $(".contact-details");
  if (details) {
    details.innerHTML = `
      ${STORE.location ? `<span>${escapeHtml(STORE.location)}</span>` : ""}
      ${STORE.hours ? `<span>${escapeHtml(STORE.hours)}</span>` : ""}
    `;
  }

  $("#contactWhatsapp").href = `https://wa.me/${STORE.whatsapp}?text=${encodeURIComponent(
    `Hello ${STORE.name}! I'd like to enquire about your products.`
  )}`;

  $(".delivery-note").textContent = STORE.delivery_note || "Delivery or collection details will be confirmed on WhatsApp.";
}

function productVisual(product, compact = false) {
  if (product.image) {
    return `<img class="${compact ? "product-real-image compact" : "product-real-image"}"
      src="${escapeHtml(product.image)}" alt="${escapeHtml(product.name)}">`;
  }
  return `<div class="${compact ? "product-art compact-art" : "product-art"}"
    data-label="${escapeHtml(product.name.split(" ")[0])}"
    style="background:#222"></div>`;
}

function renderCategories() {
  const categories = ["All", ...new Set(PRODUCTS.map(p => p.category))];

  if (!categories.includes(activeCategory)) activeCategory = "All";

  $("#categoryRow").innerHTML = categories.map(category => `
    <button class="category-btn ${category === activeCategory ? "active" : ""}"
      type="button" data-category="${escapeHtml(category)}">${escapeHtml(category)}</button>
  `).join("");

  document.querySelectorAll(".category-btn").forEach(button => {
    button.addEventListener("click", () => {
      activeCategory = button.dataset.category;
      renderCategories();
      renderProducts();
    });
  });
}

function renderProducts() {
  const filtered = PRODUCTS.filter(product => {
    const categoryMatch = activeCategory === "All" || product.category === activeCategory;
    const searchMatch = `${product.name} ${product.category} ${product.description || ""}`
      .toLowerCase().includes(searchTerm.toLowerCase());
    return categoryMatch && searchMatch;
  });

  $("#productGrid").innerHTML = filtered.map(product => `
    <article class="product-card">
      <div class="product-image">
        ${product.tag ? `<span class="product-tag">${escapeHtml(product.tag)}</span>` : ""}
        ${productVisual(product)}
      </div>
      <div class="product-info">
        <span class="product-category">${escapeHtml(product.category)}</span>
        <div class="product-name">${escapeHtml(product.name)}</div>
        <p class="product-description">${escapeHtml(product.description || "")}</p>
        <div class="product-bottom">
          <strong class="product-price">${money(product.price)}</strong>
          <button class="add-btn" type="button" data-add="${product.id}">+ Add</button>
        </div>
      </div>
    </article>
  `).join("");

  $("#emptyState").hidden = filtered.length !== 0;

  document.querySelectorAll("[data-add]").forEach(button => {
    button.addEventListener("click", () => addToCart(Number(button.dataset.add)));
  });
}

function renderCart() {
  $("#cartCount").textContent = cartQuantity();

  if (!cart.length) {
    $("#cartItems").innerHTML = "";
    $("#cartEmpty").hidden = false;
    $("#cartFooter").hidden = true;
    return;
  }

  $("#cartEmpty").hidden = true;
  $("#cartFooter").hidden = false;

  $("#cartItems").innerHTML = cart.map(item => {
    const product = getProduct(item.id);
    if (!product) return "";

    return `
      <div class="cart-item">
        <div class="cart-thumb">${productVisual(product, true)}</div>
        <div>
          <p>${escapeHtml(product.category)}</p>
          <h4>${escapeHtml(product.name)}</h4>
          <div class="qty-control">
            <button type="button" data-decrease="${product.id}">−</button>
            <span>${item.quantity}</span>
            <button type="button" data-increase="${product.id}">+</button>
          </div>
        </div>
        <strong class="cart-item-price">${money(product.price * item.quantity)}</strong>
      </div>
    `;
  }).join("");

  $("#cartSubtotal").textContent = money(cartSubtotal());

  document.querySelectorAll("[data-increase]").forEach(b =>
    b.addEventListener("click", () => changeQuantity(Number(b.dataset.increase), 1))
  );
  document.querySelectorAll("[data-decrease]").forEach(b =>
    b.addEventListener("click", () => changeQuantity(Number(b.dataset.decrease), -1))
  );
}

function addToCart(id) {
  const existing = cart.find(item => item.id === id);
  existing ? existing.quantity++ : cart.push({id, quantity:1});
  saveCart();
  renderCart();
  showToast("Added to your cart");
}

function changeQuantity(id, change) {
  const item = cart.find(entry => entry.id === id);
  if (!item) return;

  item.quantity += change;
  if (item.quantity <= 0) cart = cart.filter(entry => entry.id !== id);

  saveCart();
  renderCart();
}

function clearCart() {
  cart = [];
  saveCart();
  renderCart();
  showToast("Cart cleared");
}

function openCart() {
  document.body.classList.add("cart-open");
  $("#cartOverlay").hidden = false;
  requestAnimationFrame(() => $("#cartDrawer").classList.add("open"));
  $("#cartDrawer").setAttribute("aria-hidden", "false");
}

function closeCart() {
  $("#cartDrawer").classList.remove("open");
  $("#cartDrawer").setAttribute("aria-hidden", "true");
  document.body.classList.remove("cart-open");
  setTimeout(() => $("#cartOverlay").hidden = true, 280);
}

function openCheckout() {
  if (!cart.length) return showToast("Add a product first");
  $("#checkoutOverlay").hidden = false;
  document.body.classList.add("modal-open");
  setTimeout(() => $("#customerName").focus(), 50);
}

function closeCheckout() {
  $("#checkoutOverlay").hidden = true;
  document.body.classList.remove("modal-open");
}

function createWhatsAppMessage(data) {
  return [
    `Hello ${STORE.name}! I'd like to place an order:`,
    "",
    ...cart.map(item => {
      const p = getProduct(item.id);
      return `${item.quantity} x ${p.name} - ${money(p.price * item.quantity)}`;
    }),
    "",
    `Total: ${money(cartSubtotal())}`,
    "",
    `Name: ${data.name}`,
    `Phone: ${data.phone}`,
    `Order type: ${data.fulfilment}`,
    `Notes: ${data.notes || "None"}`,
    "",
    "Please confirm availability and the next steps. Thank you!"
  ].join("\n");
}

async function submitCheckout(event) {
  event.preventDefault();

  const data = {
    name: $("#customerName").value.trim(),
    phone: $("#customerPhone").value.trim(),
    fulfilment: $("#fulfilment").value,
    notes: $("#customerNotes").value.trim(),
    items: cart.map(item => ({id:item.id, quantity:item.quantity})),
    store: (STORE && STORE.slug) ? STORE.slug : (new URLSearchParams(location.search).get('store') || 'urban-glow')
  };

  if (!data.name || !data.phone) return;

  const button = $("#checkoutForm button[type=submit]");
  button.disabled = true;
  button.innerHTML = '<span>…</span> Creating order';

  try {
    const response = await fetch("api/orders.php", {
      method: "POST",
      headers: {"Content-Type":"application/json"},
      body: JSON.stringify(data)
    });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || "Could not create order.");

    window.open(result.whatsapp_url, "_blank", "noopener,noreferrer");
    cart = [];
    saveCart();
    renderCart();
    closeCheckout();
    closeCart();
    showToast(`Order ${result.order.order_number} created`);
    $("#checkoutForm").reset();
  } catch (error) {
    showToast(error.message);
  } finally {
    button.disabled = false;
    button.innerHTML = '<span>◉</span> Send order to WhatsApp';
  }
}

function showToast(message) {
  const toast = $("#toast");
  toast.textContent = message;
  toast.classList.add("show");
  clearTimeout(showToast.timer);
  showToast.timer = setTimeout(() => toast.classList.remove("show"), 2200);
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, char => ({
    "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"
  }[char]));
}

$("#searchInput").addEventListener("input", e => {
  searchTerm = e.target.value;
  renderProducts();
});
$("#openCartBtn").addEventListener("click", openCart);
$("#closeCartBtn").addEventListener("click", closeCart);
$("#cartOverlay").addEventListener("click", closeCart);
$("#startShoppingBtn").addEventListener("click", closeCart);
$("#clearCartBtn").addEventListener("click", clearCart);
$("#checkoutBtn").addEventListener("click", openCheckout);
$("#closeCheckoutBtn").addEventListener("click", closeCheckout);
$("#checkoutOverlay").addEventListener("click", e => {
  if (e.target === $("#checkoutOverlay")) closeCheckout();
});
$("#checkoutForm").addEventListener("submit", submitCheckout);
$("#year").textContent = new Date().getFullYear();

loadStore();
