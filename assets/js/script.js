document.addEventListener("DOMContentLoaded", () => {
  const voteButtons = document.querySelectorAll("[data-vote-action]");
  const subcategorySelect = document.querySelector("#subcategory_id");
  const categorySelect = document.querySelector("#category_id");
  const deleteForms = document.querySelectorAll("[data-confirm-delete]");
  const noteTriggers = document.querySelectorAll("[data-note-trigger]");
  const logoutConfirmModalEl = document.getElementById("logoutConfirmModal");
  const logoutConfirmAction = document.querySelector(
    "[data-confirm-logout-action]",
  );
  const logoutConfirmModal = logoutConfirmModalEl
    ? bootstrap.Modal.getOrCreateInstance(logoutConfirmModalEl)
    : null;

  document.querySelectorAll("[data-confirm-logout]").forEach((link) => {
    link.addEventListener("click", (event) => {
      if (!logoutConfirmModal || !logoutConfirmAction) return;
      event.preventDefault();
      logoutConfirmAction.setAttribute(
        "href",
        link.getAttribute("href") || "#",
      );
      logoutConfirmModal.show();
    });
  });

  voteButtons.forEach((button) => {
    button.addEventListener("click", async () => {
      const reportId = button.getAttribute("data-report-id");
      const voteType = button.getAttribute("data-vote-action");
      const loginRequired = button.getAttribute("data-login-required");

      if (loginRequired === "1") {
        const modalId = button.getAttribute("data-login-modal-target");
        const modalElement = document.getElementById(modalId);
        if (modalElement) {
          const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
          modal.show();
        }
        return;
      }

      try {
        const formData = new FormData();
        formData.append("report_id", reportId);
        formData.append("vote_type", voteType);

        const response = await fetch("/civic-tech/mahasiswa/vote.php", {
          method: "POST",
          body: formData,
          headers: {
            "X-Requested-With": "XMLHttpRequest",
          },
        });
        const result = await response.json();

        if (!result.success) {
          alert(result.message || "Gagal memproses vote.");
          return;
        }

        const upvoteEl = document.querySelector(
          '[data-upvote-count="' + reportId + '"]',
        );
        const downvoteEl = document.querySelector(
          '[data-downvote-count="' + reportId + '"]',
        );
        const netVoteEls = document.querySelectorAll(
          '[data-netvote-count="' + reportId + '"]',
        );
        const upButtons = document.querySelectorAll(
          '[data-vote-button="up"][data-report-id="' + reportId + '"]',
        );
        const downButtons = document.querySelectorAll(
          '[data-vote-button="down"][data-report-id="' + reportId + '"]',
        );

        if (upvoteEl) upvoteEl.textContent = result.data.upvote;
        if (downvoteEl) downvoteEl.textContent = result.data.downvote;
        netVoteEls.forEach((el) => (el.textContent = result.data.net_vote));

        upButtons.forEach((btn) =>
          btn.classList.toggle("active-up", result.data.vote_state === "up"),
        );
        downButtons.forEach((btn) =>
          btn.classList.toggle(
            "active-down",
            result.data.vote_state === "down",
          ),
        );
      } catch (error) {
        alert("Terjadi kesalahan jaringan.");
      }
    });
  });

  categorySelect?.addEventListener("change", async () => {
    if (!subcategorySelect) return;
    const categoryId = categorySelect.value;
    subcategorySelect.innerHTML =
      '<option value="">Memuat subkategori...</option>';
    if (!categoryId) {
      subcategorySelect.innerHTML =
        '<option value="">Pilih kategori dulu</option>';
      return;
    }
    try {
      const response = await fetch(
        "/civic-tech/get_subcategories.php?category_id=" +
          encodeURIComponent(categoryId),
      );
      const result = await response.json();
      const options = ['<option value="">-- Pilih Subkategori --</option>'];
      result.data.forEach((item) => {
        options.push(
          '<option value="' + item.id + '">' + item.name + "</option>",
        );
      });
      subcategorySelect.innerHTML = options.join("");
    } catch (error) {
      subcategorySelect.innerHTML =
        '<option value="">Gagal memuat subkategori</option>';
    }
  });

  deleteForms.forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!confirm("Yakin ingin menghapus laporan ini?")) {
        event.preventDefault();
      }
    });
  });

  noteTriggers.forEach((button) => {
    button.addEventListener("click", () => {
      const reportId = button.getAttribute("data-report-id");
      const reportTitle = button.getAttribute("data-report-title");
      const modal = document.getElementById("noteModal");
      if (!modal) return;
      const reportIdInput = modal.querySelector('input[name="report_id"]');
      const reportTitleEl = modal.querySelector("[data-note-report-title]");
      if (reportIdInput) reportIdInput.value = reportId;
      if (reportTitleEl) reportTitleEl.textContent = reportTitle || "";
    });
  });
});
