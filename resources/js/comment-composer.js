export function registerCommentComposer(Alpine) {
    Alpine.data('commentImageComposer', ({ maxBytes = 5120 * 1024, initialBody = '' } = {}) => ({
        bodyText: initialBody,
        previewUrl: null,
        fileName: '',
        hasImage: false,
        error: '',

        setFile(file) {
            this.error = '';

            if (!file) {
                this.clearImage();
                return;
            }

            const allowed = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowed.includes(file.type)) {
                this.error = 'Only JPEG, PNG, and WebP images are allowed.';
                this.clearImage(false);
                return;
            }

            if (file.size > maxBytes) {
                const maxMb = Math.round(maxBytes / 1024 / 1024);
                this.error = `Image exceeds the ${maxMb} MB limit.`;
                this.clearImage(false);
                return;
            }

            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }

            this.previewUrl = URL.createObjectURL(file);
            this.fileName = file.name || 'image';
            this.hasImage = true;
        },

        pickFile(event) {
            const file = event.target?.files?.[0] || null;
            this.setFile(file);
        },

        handlePaste(event) {
            const items = Array.from(event.clipboardData?.items || []);
            const imageItem = items.find((item) => item.kind === 'file' && item.type.startsWith('image/'));
            if (!imageItem) {
                return;
            }

            const file = imageItem.getAsFile();
            if (!file) {
                return;
            }

            event.preventDefault();
            this.setFile(file);

            if (this.hasImage && this.$refs.fileInput) {
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.fileInput.files = dt.files;
            }
        },

        clearImage(clearError = true) {
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }
            this.previewUrl = null;
            this.fileName = '';
            this.hasImage = false;
            if (clearError) {
                this.error = '';
            }
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },
    }));
}
