// DUGO Appointment Reviews Page Scripts
// Handles approve/reject button confirmations using SweetAlert2 with brand aesthetics

document.addEventListener("DOMContentLoaded", function () {
  const rejectButtons = document.querySelectorAll(".btn-reject-appointment");

  rejectButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const form = this.closest("form");
      const rejectUrl = this.getAttribute("data-action");

      if (typeof Swal === "undefined") {
        form.action = rejectUrl;
        form.submit();
        return;
      }

      Swal.fire({
        title: "Are you sure?",
        text: "You are about to reject this appointment booking. This action cannot be undone.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#e32929",
        cancelButtonColor: "#6c757d",
        confirmButtonText: "Yes, reject booking",
        cancelButtonText: "Cancel",
        customClass: {
          popup: "rounded-4 shadow-sm border",
          confirmButton: "btn btn-danger px-4 fw-bold me-2",
          cancelButton: "btn btn-outline-secondary px-4 fw-semibold",
        },
        buttonsStyling: false,
      }).then((result) => {
        if (result.isConfirmed) {
          form.action = rejectUrl;
          form.submit();
        }
      });
    });
  });

  const approveButtons = document.querySelectorAll(".btn-approve-appointment");

  approveButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const form = this.closest("form");
      const approveUrl = this.getAttribute("data-action");

      if (typeof Swal === "undefined") {
        form.action = approveUrl;
        form.submit();
        return;
      }

      Swal.fire({
        title: "Approve appointment?",
        text: "This will approve the donor's booking and document. The donor will be notified.",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#198754",
        cancelButtonColor: "#6c757d",
        confirmButtonText: "Yes, approve",
        cancelButtonText: "Cancel",
        customClass: {
          popup: "rounded-4 shadow-sm border",
          confirmButton: "btn btn-success px-4 fw-bold me-2",
          cancelButton: "btn btn-outline-secondary px-4 fw-semibold",
        },
        buttonsStyling: false,
      }).then((result) => {
        if (result.isConfirmed) {
          form.action = approveUrl;
          form.submit();
        }
      });
    });
  });

  // Auto-submit filter form when select dropdowns are changed
  const filterSelects = document.querySelectorAll(".select-filter");
  filterSelects.forEach((select) => {
    select.addEventListener("change", function () {
      const form = this.closest("form");
      if (form) {
        form.submit();
      }
    });
  });
});
