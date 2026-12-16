export const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const MIME_EXTENSIONS = {
    'image/jpeg': 'jpg',
    'image/png': 'png',
    'image/webp': 'webp',
};

export function extractClipboardImageFiles(event) {
    const items = Array.from(event?.clipboardData?.items || []);

    return items
        .filter((item) => item.kind === 'file' && item.type.startsWith('image/'))
        .map((item) => item.getAsFile())
        .filter((file) => file !== null);
}

export function registerPostImageComposer(Alpine) {
    Alpine.data('postImageComposer', ({
        maxFiles = 4,
        maxBytes = 5120 * 1024,
        existingCount = 0,
        initialRemovedIds = [],
    } = {}) => ({
        maxFiles: Number(maxFiles) || 4,
        maxBytes: Number(maxBytes) || 5120 * 1024,
        existingCount: Number(existingCount) || 0,
        removedIds: Array.isArray(initialRemovedIds) ? initialRemovedIds.map(Number) : [],
        items: [],
        clientError: '',
        pasteNotice: '',
        pasteNoticeIsError: false,
        justHighlighted: false,
        isDraggingOver: false,
        _pasteCount: 0,
        _idSeq: 0,
        _noticeTimer: null,
        _highlightTimer: null,
        _overLimitError: false,

        get keptCount() {
            return Math.max(0, this.existingCount - this.removedIds.length);
        },

        get totalCount() {
            return this.keptCount + this.items.length;
        },

        get remainingSlots() {
            return Math.max(0, this.maxFiles - this.totalCount);
        },

        get isOverLimit() {
            return this.totalCount > this.maxFiles;
        },

        destroy() {
            for (const item of this.items) {
                if (item.url) {
                    URL.revokeObjectURL(item.url);
                }
            }
            if (this._noticeTimer) {
                clearTimeout(this._noticeTimer);
            }
            if (this._highlightTimer) {
                clearTimeout(this._highlightTimer);
            }
        },

        toggleRemove(id) {
            const numericId = Number(id);
            const idx = this.removedIds.indexOf(numericId);
            if (idx === -1) {
                this.removedIds.push(numericId);
            } else {
                this.removedIds.splice(idx, 1);
            }
            this.syncOverLimitError();
        },

        syncOverLimitError() {
            if (this.isOverLimit) {
                const excess = this.totalCount - this.maxFiles;
                this.clientError = `Total images (${this.totalCount}) exceed the limit of ${this.maxFiles}. Remove ${excess} image(s) before saving.`;
                this._overLimitError = true;
            } else if (this._overLimitError) {
                this.clientError = '';
                this._overLimitError = false;
            }
        },

        normalizeFile(file, source) {
            if (source === 'paste' && (!file.name || /^(image|clipboard|pasted)(\.[^.]+)?$/i.test(file.name))) {
                this._pasteCount += 1;
                const ext = MIME_EXTENSIONS[file.type] || 'png';
                return new File([file], `pasted-image-${this._pasteCount}.${ext}`, {
                    type: file.type,
                    lastModified: file.lastModified || Date.now(),
                });
            }

            return file;
        },

        syncFileInput() {
            const input = this.$refs.fileInput;
            if (!input) {
                return;
            }

            if (this.items.length === 0) {
                input.value = '';
                return;
            }

            const dt = new DataTransfer();
            for (const item of this.items) {
                dt.items.add(item.file);
            }
            input.files = dt.files;
        },

        showPasteNotice(message, isError = false) {
            this.pasteNotice = message;
            this.pasteNoticeIsError = isError;
            if (this._noticeTimer) {
                clearTimeout(this._noticeTimer);
            }
            this._noticeTimer = setTimeout(() => {
                this.pasteNotice = '';
                this.pasteNoticeIsError = false;
            }, 4000);
        },

        triggerHighlight() {
            this.justHighlighted = true;
            if (this._highlightTimer) {
                clearTimeout(this._highlightTimer);
            }
            this._highlightTimer = setTimeout(() => {
                this.justHighlighted = false;
            }, 1200);
        },

        addFiles(rawFiles, { source = 'pick' } = {}) {
            const files = Array.from(rawFiles || []);
            if (files.length === 0) {
                this.syncFileInput();
                return 0;
            }

            if (this.isOverLimit) {
                this.syncOverLimitError();
                this.syncFileInput();
                if (source === 'paste') {
                    this.showPasteNotice(this.clientError, true);
                }
                return 0;
            }

            this.clientError = '';
            this._overLimitError = false;

            const maxMb = Math.round(this.maxBytes / 1024 / 1024);
            const errors = [];
            let skippedForLimit = 0;
            let added = 0;

            for (const file of files) {
                const displayName = file.name || 'Pasted image';

                if (!ALLOWED_IMAGE_TYPES.includes(file.type)) {
                    errors.push(`${displayName}: Only JPEG, PNG, and WebP images are allowed.`);
                    continue;
                }

                if (file.size > this.maxBytes) {
                    errors.push(`${displayName} exceeds the ${maxMb} MB limit.`);
                    continue;
                }

                if (this.remainingSlots <= 0) {
                    skippedForLimit += 1;
                    continue;
                }

                const normalized = this.normalizeFile(file, source);
                this._idSeq += 1;
                this.items.push({
                    id: `staged_${this._idSeq}`,
                    file: normalized,
                    name: normalized.name,
                    url: URL.createObjectURL(normalized),
                });
                added += 1;
            }

            if (skippedForLimit > 0) {
                if (added === 0 && skippedForLimit === files.length && errors.length === 0) {
                    errors.push(`Maximum ${this.maxFiles} images per post reached. Remove an image to add another.`);
                } else {
                    errors.push(`Skipped ${skippedForLimit} image(s): maximum ${this.maxFiles} images per post.`);
                }
            }

            this.syncFileInput();

            if (errors.length > 0) {
                this.clientError = errors.join(' ');
            }

            if (source === 'paste') {
                if (added > 0) {
                    this.triggerHighlight();
                    const label = added === 1 ? 'Image attached' : `${added} images attached`;
                    const suffix = errors.length > 0 ? ' — some files skipped' : '';
                    this.showPasteNotice(`${label} (${this.totalCount}/${this.maxFiles})${suffix}`, false);
                } else if (errors.length > 0) {
                    this.showPasteNotice(this.clientError, true);
                }
            }

            return added;
        },

        pickFiles(event) {
            this.addFiles(event.target?.files, { source: 'pick' });
        },

        removeItem(id) {
            const idx = this.items.findIndex((item) => item.id === id);
            if (idx === -1) {
                return;
            }
            const [removed] = this.items.splice(idx, 1);
            if (removed?.url) {
                URL.revokeObjectURL(removed.url);
            }
            this.syncFileInput();
            this.syncOverLimitError();
        },

        handleDragOver(event) {
            const types = Array.from(event.dataTransfer?.types || []);
            if (types.includes('Files')) {
                event.preventDefault();
                this.isDraggingOver = true;
            }
        },

        handleDragLeave(event) {
            if (!event.currentTarget.contains(event.relatedTarget)) {
                this.isDraggingOver = false;
            }
        },

        handleDrop(event) {
            event.preventDefault();
            this.isDraggingOver = false;
            this.addFiles(event.dataTransfer?.files, { source: 'drop' });
        },

        handleWindowPaste(event) {
            const files = extractClipboardImageFiles(event);
            if (files.length === 0) {
                return;
            }

            const target = event.target instanceof Element ? event.target : document.activeElement;
            if (target?.closest('[data-tierlist-builder], [role="dialog"], [data-ignore-post-paste]')) {
                return;
            }

            if (target && !this.$root.contains(target)) {
                if (target !== document.body && target !== document.documentElement) {
                    return;
                }
            }

            event.preventDefault();
            this.addFiles(files, { source: 'paste' });
        },

        handleSubmit(event) {
            if (this.isOverLimit) {
                event.preventDefault();
                this.syncOverLimitError();
            }
        },
    }));
}
