const modal = document.getElementById("hapusModal");

const tombolHapus = document.querySelectorAll(".btn-delete");

const inputId = document.getElementById("hapusProductId");

const teksId = document.getElementById("hapusId");
const teksSku = document.getElementById("hapusSku");
const teksNama = document.getElementById("hapusNama");
const teksStok = document.getElementById("hapusStok");

const tombolBatal = document.getElementById("batalHapus");

tombolHapus.forEach((button) => {
  button.addEventListener("click", () => {
    const id = button.dataset.id;
    const sku = button.dataset.sku;
    const nama = button.dataset.name;
    const stok = button.dataset.stock;

    inputId.value = id;

    teksId.textContent = id;
    teksSku.textContent = sku;
    teksNama.textContent = nama;

    teksStok.textContent = stok === "Belum dicatat" ? stok : stok + " pcs";

    modal.showModal();
  });
});

tombolBatal.addEventListener("click", () => {
  modal.close();
});
