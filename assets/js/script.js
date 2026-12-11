document.addEventListener("DOMContentLoaded", function () {
    // 1. Toggle menu navigasi pada layar HP/tablet
    const navbarToggle = document.getElementById("navbarToggle");
    const navbarMenu = document.getElementById("navbarMenu");

    if (navbarToggle && navbarMenu) {
        navbarToggle.addEventListener("click", function () {
            navbarMenu.classList.toggle("active");
        });
    }
});

// 2. Fungsi pratinjau foto otomatis sebelum di-upload (untuk foto menu & bukti transfer)
function previewGambar(input, targetId) {
    const preview = document.getElementById(targetId);
    if (!preview) return;

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.style.display = "block";
        };
        reader.readAsDataURL(input.files[0]);
    }
}