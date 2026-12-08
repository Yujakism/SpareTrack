document.addEventListener("DOMContentLoaded", () => {
  const sidebar = document.getElementById("stSidebar");
  const toggle = document.getElementById("stMenuToggle");
  const collapse = document.getElementById("stSidebarCollapse");

  const mobileScreen = window.matchMedia("(max-width: 768px)");

  if (!sidebar || !toggle || !collapse) {
    return;
  }

  // Mengatur kondisi menu
  function setMenu(open) {
    sidebar.classList.toggle("is-open", open);

    toggle.setAttribute("aria-expanded", String(open));

    toggle.setAttribute(
      "aria-label",
      open ? "Tutup menu navigasi" : "Buka menu navigasi",
    );

    // Mencegah fokus ke menu yang tersembunyi
    collapse.inert = mobileScreen.matches && !open;
  }

  // Klik hamburger
  toggle.addEventListener("click", () => {
    const isOpen = sidebar.classList.contains("is-open");

    setMenu(!isOpen);
  });

  // Tutup menu ketika salah satu navigasi dipilih
  sidebar.querySelectorAll("a.st-nav-link").forEach((link) => {
    link.addEventListener("click", () => {
      if (mobileScreen.matches) {
        setMenu(false);
      }
    });
  });

  // Tutup menu menggunakan Escape
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && sidebar.classList.contains("is-open")) {
      setMenu(false);
      toggle.focus();
    }
  });

  // Reset ketika ukuran layar berubah
  mobileScreen.addEventListener("change", () => {
    setMenu(false);
  });

  // Kondisi awal
  setMenu(false);
});

/* =====================================
   LOGOUT CONFIRMATION
   ===================================== */

document.addEventListener("DOMContentLoaded", () => {
  const logoutTrigger = document.getElementById("stLogoutTrigger");
  const logoutModal = document.getElementById("stLogoutModal");
  const logoutCancel = document.getElementById("stLogoutCancel");

  if (!logoutTrigger || !logoutModal || !logoutCancel) {
    return;
  }

  // Membuka pop-up
  logoutTrigger.addEventListener("click", () => {
    logoutModal.showModal();
  });

  // Membatalkan logout
  logoutCancel.addEventListener("click", () => {
    logoutModal.close();
  });

  // Menutup pop-up ketika area luar ditekan
  logoutModal.addEventListener("click", (event) => {
    if (event.target !== logoutModal) {
      return;
    }

    const rect = logoutModal.getBoundingClientRect();

    const outside =
      event.clientX < rect.left ||
      event.clientX > rect.right ||
      event.clientY < rect.top ||
      event.clientY > rect.bottom;

    if (outside) {
      logoutModal.close();
    }
  });
});
