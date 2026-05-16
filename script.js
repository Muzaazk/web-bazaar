// Notification function
function showNotification(message, type = "success") {
  const notification = document.getElementById("notification");
  if (!notification) return;

  notification.textContent = message;
  notification.className = "notification show " + type;

  setTimeout(() => {
    notification.classList.remove("show");
  }, 4000);
}

// Format number to Indonesian Rupiah
function formatRupiah(number) {
  return "Rp " + number.toLocaleString("id-ID");
}

// Validate stock availability
function validateStock(input) {
  const quantity = parseInt(input.value) || 0;
  const maxStock = parseInt(input.getAttribute("max"));

  if (quantity > maxStock) {
    input.value = maxStock;
    showNotification("Jumlah melebihi stok yang tersedia!", "error");
  }

  if (quantity < 0) {
    input.value = 0;
  }
}

// Add validation to all quantity inputs on page load
document.addEventListener("DOMContentLoaded", function () {
  const quantityInputs = document.querySelectorAll(".quantity-input");

  quantityInputs.forEach((input) => {
    input.addEventListener("change", function () {
      validateStock(this);
    });

    input.addEventListener("blur", function () {
      validateStock(this);
    });
  });
});
