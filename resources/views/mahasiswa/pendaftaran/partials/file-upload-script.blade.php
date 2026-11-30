<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-file-upload]').forEach((wrapper) => {
            const input = wrapper.querySelector('[data-file-input]');
            const fileName = wrapper.querySelector('[data-file-name]');
            const fileSize = wrapper.querySelector('[data-file-size]');
            const previewLink = wrapper.querySelector('[data-preview-link]');
            const resetButton = wrapper.querySelector('[data-reset-file]');

            if (!input) {
                return;
            }

            const formatSize = (bytes) => {
                if (!bytes) {
                    return '0 KB';
                }

                if (bytes < 1024 * 1024) {
                    return `${(bytes / 1024).toFixed(1)} KB`;
                }

                return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
            };

            const clearSelection = () => {
                input.value = '';
                fileName.textContent = 'Belum ada file dipilih';
                fileSize.textContent = 'Silakan pilih file untuk ditinjau sebelum submit.';
                previewLink.classList.add('hidden');
                previewLink.removeAttribute('href');
                resetButton.classList.add('hidden');
            };

            input.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) {
                    clearSelection();
                    return;
                }

                const previewUrl = URL.createObjectURL(file);
                fileName.textContent = file.name;
                fileSize.textContent = `${formatSize(file.size)} • ${file.type || 'application/pdf'}`;
                previewLink.href = previewUrl;
                previewLink.classList.remove('hidden');
                resetButton.classList.remove('hidden');
            });

            resetButton.addEventListener('click', () => {
                clearSelection();
            });
        });
    });
</script>
