document.addEventListener('DOMContentLoaded', () => {
    // Konfirmasi aksi pada form dengan atribut data-confirm
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Apakah Anda yakin?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Tutup otomatis alert sukses setelah 5 detik
    document.querySelectorAll('.alert[data-autohide="true"]').forEach((el) => {
        window.setTimeout(() => {
            if (window.bootstrap && window.bootstrap.Alert) {
                const inst = window.bootstrap.Alert.getOrCreateInstance(el);
                inst.close();
            }
        }, 5000);
    });
});
