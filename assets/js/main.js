function showToast(message, isError = false) {
  let toast = document.getElementById("toast");
  if (!toast) {
    toast = document.createElement("div");
    toast.id = "toast";
    document.body.appendChild(toast);
  }
  toast.textContent = message;
  toast.style.background = isError ? "#dc3545" : "#198754";
  toast.style.display = "block";
  clearTimeout(showToast.timer);
  showToast.timer = setTimeout(() => (toast.style.display = "none"), 2500);
}

document.addEventListener("click", async (event) => {
  const btn = event.target.closest(".btn-add");
  if (!btn || btn.disabled) return;

  const id = Number(btn.dataset.id);
  let qty = 1;
  if (btn.dataset.qtyInput) {
    const input = document.querySelector(btn.dataset.qtyInput);
    qty = Math.max(1, parseInt(input.value, 10) || 1);
  }

  btn.disabled = true;
  try {
    const res = await fetch("api/cart.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id, qty }),
    });
    const data = await res.json();

    if (data.ok) {
      document.getElementById("cart-count").textContent = data.count;
      showToast(data.message);
    } else {
      showToast(data.message, true);
    }
  } catch (err) {
    showToast("Có lỗi xảy ra, thử lại sau", true);
  } finally {
    btn.disabled = false;
  }
});

function formatPrice(n) {
  return Number(n).toLocaleString("vi-VN") + "đ";
}

async function cartRequest(payload) {
  const res = await fetch("api/cart.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload),
  });
  return res.json();
}

function updateHeaderCount(count) {
  const el = document.getElementById("cart-count");
  if (el) el.textContent = count;
}

document.addEventListener("change", async (event) => {
  const input = event.target.closest(".cart-qty");
  if (!input) return;

  const row = input.closest("tr");
  const id = Number(row.dataset.id);
  const qty = Math.max(1, parseInt(input.value, 10) || 1);

  try {
    const data = await cartRequest({ action: "update", id, qty });
    if (!data.ok) {
      showToast(data.message, true);
      return;
    }
    input.value = data.qty;
    row.querySelector(".line-total").textContent = formatPrice(data.line_total);
    document.getElementById("cart-total").textContent = formatPrice(data.total);
    updateHeaderCount(data.count);
    showToast(data.message);
  } catch (err) {
    showToast("Có lỗi xảy ra, thử lại sau", true);
  }
});

document.addEventListener("click", async (event) => {
  const btn = event.target.closest(".cart-remove");
  if (!btn) return;

  const row = btn.closest("tr");
  const id = Number(row.dataset.id);

  try {
    const data = await cartRequest({ action: "remove", id });
    if (!data.ok) {
      showToast(data.message, true);
      return;
    }
    updateHeaderCount(data.count);
    if (data.count === 0) {
      location.reload();
      return;
    }
    row.remove();
    document.getElementById("cart-total").textContent = formatPrice(data.total);
    showToast(data.message);
  } catch (err) {
    showToast("Có lỗi xảy ra, thử lại sau", true);
  }
});
