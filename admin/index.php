<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_admin();
$adminBusiness = db()->prepare('SELECT name, slug FROM businesses WHERE id = ?');
$adminBusiness->execute([current_business_id()]);
$adminBusiness = $adminBusiness->fetch() ?: ['name' => 'Store', 'slug' => 'urban-glow'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($adminBusiness['name']) ?> · Store Dashboard</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="admin-shell">
  <aside class="sidebar">
    <div class="side-brand"><span>UG</span><strong><?= htmlspecialchars($adminBusiness['name']) ?></strong></div>
    <nav>
      <button class="nav-btn active" data-section="dashboard">Dashboard</button>
      <button class="nav-btn" data-section="orders">Orders</button>
      <button class="nav-btn" data-section="products">Products</button>
      <button class="nav-btn" data-section="categories">Categories</button>
      <button class="nav-btn" data-section="settings">Store settings</button>
    </nav>
    <a class="side-link" href="../index.html?store=<?= urlencode($adminBusiness['slug']) ?>" target="_blank">View store ↗</a>
    <a class="side-link" href="logout.php">Log out</a>
  </aside>

  <main class="admin-main">
    <header class="admin-top">
      <div>
        <span class="eyebrow">DASHBOARD</span>
        <h1 id="pageTitle">Store overview</h1>
      </div>
      <div class="admin-user">Signed in as <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></div>
    </header>

    <section class="admin-section active" id="section-dashboard">
      <div class="stat-grid">
        <div class="stat-card"><span>Products</span><strong id="statProducts">0</strong></div>
        <div class="stat-card"><span>Available</span><strong id="statAvailable">0</strong></div>
        <div class="stat-card"><span>Categories</span><strong id="statCategories">0</strong></div>
        <div class="stat-card order-stat"><span>Pending orders</span><strong id="statPendingOrders">0</strong></div>
        <div class="stat-card order-stat"><span>Orders</span><strong id="statOrders">0</strong></div>
        <div class="stat-card order-stat"><span>Order value</span><strong id="statOrderValue">R0.00</strong></div>
      </div>
      <div class="panel">
        <div class="panel-heading"><div><h2>Quick start</h2><p>Manage the catalogue without editing JavaScript.</p></div></div>
        <div class="quick-grid">
          <button class="quick-card" data-go="products"><b>＋</b><strong>Add a product</strong><span>Upload an image, set a price and publish it.</span></button>
          <button class="quick-card" data-go="settings"><b>⚙</b><strong>Update store details</strong><span>Change your WhatsApp number, name and hours.</span></button>
          <button class="quick-card" data-go="categories"><b>▦</b><strong>Manage categories</strong><span>Create categories for easier product browsing.</span></button>
        </div>
      </div>
    </section>

    <section class="admin-section" id="section-orders">
      <div class="section-toolbar">
        <div><h2>Orders</h2><p>Track every order submitted through the storefront.</p></div>
        <select id="orderFilter" class="order-filter">
          <option value="">All orders</option><option>Pending</option><option>Confirmed</option><option>Preparing</option><option>Ready</option><option>Completed</option><option>Cancelled</option>
        </select>
      </div>
      <div class="order-status-strip" id="orderStatusStrip"></div>
      <div class="panel">
        <div class="table-wrap">
          <table>
            <thead><tr><th>Order</th><th>Customer</th><th>Type</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody id="ordersTable"></tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="admin-section" id="section-products">
      <div class="section-toolbar">
        <div><h2>Products</h2><p>Add, edit, hide or remove products.</p></div>
        <button class="btn btn-dark" id="newProductBtn">＋ Add product</button>
      </div>
      <div class="panel">
        <div class="table-wrap">
          <table>
            <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Status</th><th></th></tr></thead>
            <tbody id="productsTable"></tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="admin-section" id="section-categories">
      <div class="section-toolbar">
        <div><h2>Categories</h2><p>Keep your storefront organised.</p></div>
      </div>
      <div class="two-column">
        <div class="panel">
          <h3>Add category</h3>
          <form id="categoryForm" class="stack-form">
            <label>Category name<input id="categoryName" required placeholder="e.g. Skincare"></label>
            <button class="btn btn-dark" type="submit">Add category</button>
          </form>
        </div>
        <div class="panel">
          <h3>Current categories</h3>
          <div id="categoryList" class="category-list"></div>
        </div>
      </div>
    </section>

    <section class="admin-section" id="section-settings">
      <div class="section-toolbar">
        <div><h2>Store builder</h2><p>Customise the storefront without touching code.</p></div>
      </div>

      <div class="builder-layout">
        <div class="panel builder-form-panel">
          <form id="settingsForm" class="settings-form">
            <div class="builder-group">
              <span class="builder-label">Business identity</span>
              <div class="settings-grid">
                <label>Business name<input id="businessName" required></label>
                <label>Tagline<input id="businessTagline"></label>
                <label>WhatsApp number<input id="businessWhatsapp" required placeholder="27821234567"></label>
                <label>Location<input id="businessLocation"></label>
                <label>Business hours<input id="businessHours"></label>
                <label>Delivery / collection note<input id="deliveryNote"></label>
              </div>
            </div>

            <div class="builder-group">
              <span class="builder-label">Hero section</span>
              <div class="settings-grid">
                <label>Hero heading<textarea id="heroTitle" rows="2"></textarea></label>
                <label>Hero description<textarea id="heroText" rows="2"></textarea></label>
                <label>Hero image<input id="heroImage" type="file" accept="image/jpeg,image/png,image/webp"></label>
                <label>Logo<input id="businessLogo" type="file" accept="image/jpeg,image/png,image/webp"></label>
              </div>
            </div>

            <div class="builder-group">
              <span class="builder-label">Brand colours</span>
              <div class="color-grid">
                <label>Primary colour<div class="color-input"><input id="primaryColor" type="color" value="#d8ef63"><input id="primaryHex" maxlength="7"></div></label>
                <label>Secondary colour<div class="color-input"><input id="secondaryColor" type="color" value="#171717"><input id="secondaryHex" maxlength="7"></div></label>
              </div>
            </div>

            <div class="builder-group">
              <span class="builder-label">Store sections</span>
              <div class="toggle-grid">
                <label class="toggle-row"><input id="showHero" type="checkbox"><span>Show hero</span></label>
                <label class="toggle-row"><input id="showCategories" type="checkbox"><span>Show categories</span></label>
                <label class="toggle-row"><input id="showContact" type="checkbox"><span>Show contact section</span></label>
                <label class="toggle-row"><input id="deliveryEnabled" type="checkbox"><span>Delivery available</span></label>
              </div>
            </div>

            <div class="builder-group">
              <span class="builder-label">Social links</span>
              <div class="settings-grid">
                <label>Instagram URL<input id="instagram" type="url" placeholder="https://instagram.com/..."></label>
                <label>Facebook URL<input id="facebook" type="url" placeholder="https://facebook.com/..."></label>
                <label>TikTok URL<input id="tiktok" type="url" placeholder="https://tiktok.com/@..."></label>
              </div>
            </div>

            <div class="settings-actions builder-save">
              <button class="btn btn-dark" type="submit">Save storefront</button>
              <span class="save-hint">Changes update the public store immediately.</span>
            </div>
          </form>
        </div>

        <div class="builder-preview-wrap">
          <div class="preview-top"><span>LIVE PREVIEW</span><small>Updates as you type</small></div>
          <div class="store-preview" id="storePreview">
            <div class="preview-nav">
              <div class="preview-brand"><span id="previewLogo">UG</span><strong id="previewName">Urban Glow</strong></div>
              <span class="preview-cart">Cart</span>
            </div>
            <div class="preview-hero" id="previewHero">
              <div class="preview-hero-copy">
                <span class="preview-kicker">WELCOME</span>
                <h3 id="previewHeroTitle">Beauty, care & everyday essentials.</h3>
                <p id="previewHeroText">Choose your favourites and send your order straight to WhatsApp.</p>
                <button type="button">Shop now</button>
              </div>
              <div class="preview-hero-image" id="previewHeroImage"></div>
            </div>
            <div class="preview-section">
              <span>SHOP</span><h4>Featured products</h4>
              <div class="preview-products"><i></i><i></i><i></i></div>
            </div>
            <div class="preview-footer" id="previewContact">
              <strong id="previewFooterName">Urban Glow</strong>
              <span id="previewFooterTagline">Beauty & Care</span>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
</div>

<div class="modal" id="productModal" hidden>
  <div class="modal-card">
    <button class="modal-x" id="closeProductModal">×</button>
    <span class="eyebrow">CATALOGUE</span>
    <h2 id="productModalTitle">Add product</h2>
    <form id="productForm" enctype="multipart/form-data">
      <input type="hidden" id="productId">
      <div class="form-grid">
        <label>Product name<input id="productName" name="name" required></label>
        <label>Price<input id="productPrice" name="price" type="number" min="0" step="0.01" required></label>
        <label>Category<select id="productCategory" name="category_id"></select></label>
        <label>Tag<input id="productTag" name="tag" placeholder="NEW, POPULAR, etc."></label>
      </div>
      <label>Description<textarea id="productDescription" name="description" rows="4"></textarea></label>
      <label>Product image<input id="productImage" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif"></label>
      <div class="image-help">Maximum 5MB. JPG, PNG, WEBP and GIF supported.</div>
      <label class="check-label"><input id="productAvailable" name="is_available" type="checkbox" checked> Available in store</label>
      <div class="modal-actions">
        <button class="btn btn-light" type="button" id="cancelProductBtn">Cancel</button>
        <button class="btn btn-dark" type="submit">Save product</button>
      </div>
    </form>
  </div>
</div>


<div class="modal" id="orderModal" hidden>
  <div class="modal-card order-modal-card">
    <button class="modal-x" id="closeOrderModal">×</button>
    <div id="orderDetail"></div>
  </div>
</div>

<div class="admin-toast" id="adminToast"></div>
<script src="admin.js"></script>
</body>
</html>
