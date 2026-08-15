(() => {
  document.addEventListener("DOMContentLoaded", function () {
    var filterBtns = document.querySelectorAll(".faq-filter-btn");
    var rows = document.querySelectorAll(".faq-row");
    var catColorMap = {
      donation_process: "danger",
      eligibility: "success",
      appointments: "primary",
      blood_drive_events: "warning",
      blood_requests: "info",
      organization_requests: "secondary",
      account_profile: "dark",
      general: "secondary",
      registration: "primary",
      requests: "info",
    };
    function getCatColor(cat) {
      return catColorMap[cat] || "secondary";
    }
    filterBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        filterBtns.forEach(function (b) {
          b.classList.remove("active");
          b.classList.replace("btn-danger", "btn-outline-danger");
          b.classList.replace("btn-success", "btn-outline-success");
          b.classList.replace("btn-primary", "btn-outline-primary");
          b.classList.replace("btn-warning", "btn-outline-warning");
          b.classList.replace("btn-info", "btn-outline-info");
          b.classList.replace("btn-secondary", "btn-outline-secondary");
          b.classList.replace("btn-dark", "btn-outline-dark");
        });
        btn.classList.add("active");
        var cat = btn.getAttribute("data-category");
        if (cat === "all") {
          btn.classList.replace("btn-outline-danger", "btn-danger");
        } else {
          btn.classList.remove("btn-outline-" + getCatColor(cat));
          btn.classList.add("btn-" + getCatColor(cat));
        }
        rows.forEach(function (row) {
          var rowCat = row.getAttribute("data-category");
          row.style.display = cat === "all" || rowCat === cat ? "" : "none";
        });
      });
    });
    var sortableEl = document.getElementById("faqSortable");
    if (!sortableEl || typeof Sortable === "undefined") return;
    var card = sortableEl.closest("[data-csrf-name]");
    if (!card) return;
    var csrfName = card.getAttribute("data-csrf-name");
    var csrfHash = card.getAttribute("data-csrf-hash");
    var reorderUrl = card.getAttribute("data-reorder-url");
    Sortable.create(sortableEl, {
      handle: ".faq-drag-handle",
      animation: 150,
      ghostClass: "table-active",
      onEnd: function () {
        var order = [];
        var allRows = sortableEl.querySelectorAll(".faq-row");
        allRows.forEach(function (row, i) {
          order.push({
            id: parseInt(row.getAttribute("data-id"), 10),
            sort_order: i + 1,
          });
        });
        fetch(reorderUrl, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest",
            "X-CSRF-TOKEN": csrfHash,
          },
          body: JSON.stringify({ items: order }),
        })
          .then(function (res) {
            return res.json();
          })
          .then(function (data) {
            if (data.csrf) {
              csrfHash = data.csrf.hash || csrfHash;
              card.setAttribute("data-csrf-hash", csrfHash);
            }
            if (typeof initToasts === "function") {
              initToasts().show({
                title: "Order Updated",
                body: "FAQ display order has been saved.",
                color: data.success ? "success" : "danger",
              });
            }
          })
          .catch(function () {
            if (typeof initToasts === "function") {
              initToasts().show({
                title: "Error",
                body: "Failed to save the new order.",
                color: "danger",
              });
            }
          });
      },
    });
  });
})();
