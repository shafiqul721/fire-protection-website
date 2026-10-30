(function () {
  const cartItemsWrap = document.getElementById("cartItems");
  const payBtn = document.getElementById("payBtn");
  if (!cartItemsWrap) return;

  async function cartAction(action, productId, qty) {
    const body = new URLSearchParams({
      action,
      product_id: productId,
      qty: qty ?? 1,
    });
    const res = await fetch("ajax/cart-action.php", { method: "POST", body });
    if (!res.ok) {
      alert("Something went wrong updating your cart. Please try again.");
      return null;
    }
    return res.json();
  }

  function render(summary) {
    if (!summary.items.length) {
      cartItemsWrap.innerHTML = '<p class="cart-empty">Your cart is empty.</p>';
    } else {
      cartItemsWrap.innerHTML = summary.items
        .map(
          (item) => `
        <div class="cart-item" data-id="${item.id}">
          <div class="thumb">${imageSrc(item.image) ? `<img src="${escapeAttr(imageSrc(item.image))}" alt="${escapeAttr(item.name)}">` : ""}</div>
          <div class="info">
            <div class="name">${escapeHtml(item.name)}</div>
            <div class="qty-controls">
              <button class="js-qty-down" type="button">−</button>
              <span class="js-qty">${item.qty}</span>
              <button class="js-qty-up" type="button">+</button>
            </div>
          </div>
          <div class="line-price">RM <span class="js-line-total">${item.line_total.toFixed(2)}</span></div>
        </div>
      `,
        )
        .join("");
    }
    document.getElementById("sumDelivery").textContent =
      summary.delivery.toFixed(2);
    document.getElementById("sumTax").textContent = summary.tax.toFixed(2);
    document.getElementById("sumTotal").textContent = summary.total.toFixed(2);
    if (payBtn) payBtn.disabled = summary.items.length === 0;
    const loginPayBtn = document.getElementById("loginToPayBtn");
    if (loginPayBtn) {
      const empty = summary.items.length === 0;
      loginPayBtn.classList.toggle("is-disabled", empty);
      if (empty) loginPayBtn.setAttribute("aria-disabled", "true");
      else loginPayBtn.removeAttribute("aria-disabled");
    }

    const badge = document.querySelector(".cart-count");
    if (badge) {
      if (summary.count > 0) {
        badge.textContent = summary.count;
        badge.style.display = "flex";
      } else {
        badge.style.display = "none";
      }
    }
  }

  function escapeHtml(str) {
    const div = document.createElement("div");
    div.textContent = str;
    return div.innerHTML;
  }

  function escapeAttr(str) {
    return escapeHtml(String(str)).replace(/"/g, "&quot;");
  }

  // Admin uploads are saved as "uploads/products/xxx.jpg"; older images are just a file name.
  function imageSrc(img) {
    img = (img || "").trim();
    if (!img) return "";
    return img.includes("/") ? img : "assets/images/products/" + img;
  }

  document.querySelectorAll(".js-add-cart").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const summary = await cartAction("add", btn.dataset.id, 1);
      if (summary) render(summary);
    });
  });

  cartItemsWrap.addEventListener("click", async (e) => {
    const row = e.target.closest(".cart-item");
    if (!row) return;
    const id = row.dataset.id;
    const qtyEl = row.querySelector(".js-qty");
    let qty = parseInt(qtyEl.textContent, 10);

    if (e.target.classList.contains("js-qty-up")) qty += 1;
    else if (e.target.classList.contains("js-qty-down")) qty -= 1;
    else return;

    const summary = await cartAction("update", id, qty);
    if (summary) render(summary);
  });
})();