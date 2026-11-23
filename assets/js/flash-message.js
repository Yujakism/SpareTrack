document.addEventListener("DOMContentLoaded", () => {
  const notifications = document.querySelectorAll(
    ".flash-success, .flash-error",
  );

  notifications.forEach((notification) => {
    // Notifikasi tampil selama 4 detik
    setTimeout(() => {
      // Jalankan animasi menghilang
      notification.classList.add("flash-hiding");

      // Setelah animasi, hapus elemen dari layout
      setTimeout(() => {
        notification.remove();
      }, 350);
    }, 4000);
  });
});
