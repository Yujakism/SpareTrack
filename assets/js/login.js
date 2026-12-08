document.addEventListener("DOMContentLoaded", () => {
  const passwordInput = document.getElementById("password");
  const togglePassword = document.getElementById("togglePassword");

  const eyeOpen = document.querySelector("#togglePassword .icon-eye");
  const eyeClosed = document.querySelector("#togglePassword .icon-eye-off");

  if (!passwordInput || !togglePassword || !eyeOpen || !eyeClosed) {
    return;
  }

  let iconAnimation;

  function updatePasswordIcon(animate = false) {
    const isVisible = passwordInput.type === "text";

    // Mengatur tampilan ikon
    eyeOpen.style.setProperty(
      "display",
      isVisible ? "block" : "none",
      "important",
    );

    eyeClosed.style.setProperty(
      "display",
      isVisible ? "none" : "block",
      "important",
    );

    togglePassword.classList.toggle("is-visible", isVisible);

    togglePassword.setAttribute(
      "aria-label",
      isVisible ? "Sembunyikan password" : "Tampilkan password",
    );

    togglePassword.setAttribute("aria-pressed", String(isVisible));

    // Menentukan ikon yang sedang aktif
    const activeIcon = isVisible ? eyeOpen : eyeClosed;

    // Menghentikan animasi sebelumnya
    if (iconAnimation) {
      iconAnimation.cancel();
    }

    // Menjalankan animasi setiap kali ikon berubah
    if (
      animate &&
      !window.matchMedia("(prefers-reduced-motion: reduce)").matches
    ) {
      iconAnimation = activeIcon.animate(
        [
          {
            opacity: 0,
            transform: "scale(0.4) rotate(-25deg)",
          },
          {
            opacity: 1,
            transform: "scale(1.25) rotate(5deg)",
            offset: 0.65,
          },
          {
            opacity: 1,
            transform: "scale(1) rotate(0deg)",
          },
        ],
        {
          duration: 400,
          easing: "ease-out",
        },
      );
    }
  }

  togglePassword.addEventListener("click", () => {
    passwordInput.type =
      passwordInput.type === "password" ? "text" : "password";

    updatePasswordIcon(true);
  });

  // Kondisi awal tanpa animasi
  updatePasswordIcon(false);
});
