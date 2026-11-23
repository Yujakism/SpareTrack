const pilihBarang = document.getElementById("product_id");
const inputJumlah = document.getElementById("quantity");

const tampilStok = document.getElementById("stokTersedia");
const tampilSisa = document.getElementById("sisaStok");

function updateInformasiStok() {
  const option = pilihBarang.selectedOptions[0];

  if (!pilihBarang.value) {
    tampilStok.textContent = "Pilih barang dahulu";
    tampilSisa.textContent = "-";

    inputJumlah.value = "";
    inputJumlah.disabled = true;
    inputJumlah.removeAttribute("max");

    return;
  }

  const stok = Number(option.dataset.stock);
  const satuan = option.dataset.unit || "pcs";

  // Menampilkan stok tersedia
  tampilStok.textContent = stok + " " + satuan;

  // Membatasi input sesuai stok
  inputJumlah.disabled = false;
  inputJumlah.max = String(stok);

  const jumlah = Number(inputJumlah.value) || 0;

  const sisa = stok - jumlah;

  tampilSisa.textContent = sisa + " " + satuan;

  // Tampilan peringatan jika jumlah melebihi stok
  if (jumlah > stok || jumlah < 0) {
    tampilSisa.classList.add("stock-danger");
  } else {
    tampilSisa.classList.remove("stock-danger");
  }
}

// Ketika pilihan barang berubah
pilihBarang.addEventListener("change", () => {
  inputJumlah.value = "";
  updateInformasiStok();
});

// Ketika jumlah barang keluar diketik
inputJumlah.addEventListener("input", updateInformasiStok);

// Inisialisasi saat halaman dibuka
updateInformasiStok();
