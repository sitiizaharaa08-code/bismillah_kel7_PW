console.log("SORA HOME - JavaScript berhasil terhubung!");

document.addEventListener("DOMContentLoaded", function () {
    console.log("Sora Home berhasil dimuat!");

    // Galeri foto di halaman detail
    const fotoUtama = document.getElementById("fotoUtama");
    const thumbs = document.querySelectorAll(".gallery-thumbs .thumb");

    thumbs.forEach(function (thumb) {
        thumb.addEventListener("click", function () {
            fotoUtama.src = thumb.src;
            thumbs.forEach(function (t) { t.classList.remove("active"); });
            thumb.classList.add("active");
        });
    });
});

    // Preview foto di form tambah properti
    const inputFoto = document.getElementById("inputFoto");
    const previewFoto = document.getElementById("previewFoto");

    if (inputFoto) {
        inputFoto.addEventListener("change", function () {
            previewFoto.innerHTML = "";
            Array.from(inputFoto.files).slice(0, 5).forEach(function (file) {
                const img = document.createElement("img");
                img.src = URL.createObjectURL(file);
                previewFoto.appendChild(img);
            });
        });
    }