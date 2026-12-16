import { ALLOWED_IMAGE_TYPES, extractClipboardImageFiles } from './post-image-composer';

const TIER_COLOR_CLASSES = {
    red: 'bg-rose-500/90 text-white border-rose-400/40',
    orange: 'bg-orange-500/90 text-white border-orange-400/40',
    amber: 'bg-amber-400/95 text-slate-950 border-amber-300/50',
    green: 'bg-emerald-500/90 text-white border-emerald-400/40',
    teal: 'bg-teal-500/90 text-white border-teal-400/40',
    blue: 'bg-sky-500/90 text-white border-sky-400/40',
    indigo: 'bg-indigo-500/90 text-white border-indigo-400/40',
    purple: 'bg-purple-500/90 text-white border-purple-400/40',
    pink: 'bg-pink-500/90 text-white border-pink-400/40',
    slate: 'bg-slate-500/90 text-white border-slate-400/40',
};

const TIER_SWATCH_CLASSES = {
    red: 'bg-rose-500',
    orange: 'bg-orange-500',
    amber: 'bg-amber-400',
    green: 'bg-emerald-500',
    teal: 'bg-teal-500',
    blue: 'bg-sky-500',
    indigo: 'bg-indigo-500',
    purple: 'bg-purple-500',
    pink: 'bg-pink-500',
    slate: 'bg-slate-500',
};

function makeId(prefix) {
    return `${prefix}_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 7)}`;
}

async function downscaleTileFile(file, maxEdge = 480) {
    try {
        const bitmap = await createImageBitmap(file);
        const longest = Math.max(bitmap.width, bitmap.height);
        if (longest <= maxEdge && file.size <= 350 * 1024) {
            bitmap.close();
            return file;
        }
        const scale = longest > maxEdge ? maxEdge / longest : 1;
        const w = Math.max(1, Math.round(bitmap.width * scale));
        const h = Math.max(1, Math.round(bitmap.height * scale));
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(bitmap, 0, 0, w, h);
        bitmap.close();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.82))
            || await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));

        if (!blob) {
            return file;
        }

        const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
        const base = file.name.replace(/\.[^.]+$/, '') || 'tile';
        return new File([blob], `${base}.${ext}`, { type: blob.type });
    } catch {
        return file;
    }
}

export function registerTierListComponents(Alpine) {
    Alpine.data('tierListBuilder', ({
        initialTiers,
        initialItems,
        initialTitle,
        remixedFromPostId,
        remixedFromTitle,
        colors,
        limits,
    }) => ({
        title: initialTitle || '',
        remixedFromPostId: remixedFromPostId || null,
        remixedFromTitle: remixedFromTitle || '',
        tiers: Array.isArray(initialTiers) && initialTiers.length
            ? initialTiers.map((t, idx) => ({
                client_id: t.client_id || `tier_${idx + 1}`,
                label: t.label || `Tier ${idx + 1}`,
                color: t.color || 'slate',
            }))
            : [],
        items: Array.isArray(initialItems)
            ? initialItems.map((it, idx) => ({
                id: it.id || `item_${idx + 1}`,
                label: it.label || '',
                tier_client_id: it.tier_client_id || null,
                preview_url: it.preview_url || null,
                upload_key: null,
                source_item_id: it.source_item_id || null,
            }))
            : [],
        colors: colors || Object.keys(TIER_COLOR_CLASSES),
        limits: limits || { minTiers: 2, maxTiers: 10, maxItems: 30, maxImages: 20, maxUploadKb: 3072 },
        newTextItem: '',
        selectedItemId: null,
        draggingItemId: null,
        dragOverTierId: undefined,
        colorPickerTierId: null,
        clientError: '',
        uploadFiles: new Map(),

        tierBadgeClasses(color) {
            return TIER_COLOR_CLASSES[color] || TIER_COLOR_CLASSES.slate;
        },

        tierSwatchClasses(color) {
            return TIER_SWATCH_CLASSES[color] || TIER_SWATCH_CLASSES.slate;
        },

        itemsForTier(tierClientId) {
            return this.items.filter((item) => item.tier_client_id === tierClientId);
        },

        get unrankedItems() {
            return this.items.filter((item) => !item.tier_client_id);
        },

        get selectedItem() {
            return this.items.find((item) => item.id === this.selectedItemId) || null;
        },

        get imageTileCount() {
            return this.items.filter((item) => Boolean(item.preview_url)).length;
        },

        get rankedCount() {
            return this.items.filter((item) => Boolean(item.tier_client_id)).length;
        },

        get serializedPayload() {
            return JSON.stringify({
                title: this.title,
                remixed_from_post_id: this.remixedFromPostId,
                tiers: this.tiers.map((t) => ({
                    client_id: t.client_id,
                    label: t.label,
                    color: t.color,
                })),
                items: this.items.map((it) => ({
                    label: it.label,
                    tier_client_id: it.tier_client_id,
                    upload_key: it.upload_key,
                    source_item_id: it.source_item_id,
                })),
            });
        },

        addTier() {
            this.clientError = '';
            if (this.tiers.length >= this.limits.maxTiers) {
                this.clientError = `Maximum ${this.limits.maxTiers} tier rows allowed.`;
                return;
            }
            const usedColors = new Set(this.tiers.map((t) => t.color));
            const nextColor = this.colors.find((c) => !usedColors.has(c)) || 'slate';
            this.tiers.push({
                client_id: makeId('tier'),
                label: `Tier ${this.tiers.length + 1}`,
                color: nextColor,
            });
        },

        removeTier(clientId) {
            this.clientError = '';
            if (this.tiers.length <= this.limits.minTiers) {
                this.clientError = `At least ${this.limits.minTiers} tier rows are required.`;
                return;
            }
            this.items.forEach((item) => {
                if (item.tier_client_id === clientId) {
                    item.tier_client_id = null;
                }
            });
            this.tiers = this.tiers.filter((t) => t.client_id !== clientId);
            if (this.colorPickerTierId === clientId) {
                this.colorPickerTierId = null;
            }
        },

        moveTier(index, delta) {
            const target = index + delta;
            if (target < 0 || target >= this.tiers.length) {
                return;
            }
            const copy = [...this.tiers];
            const [moved] = copy.splice(index, 1);
            copy.splice(target, 0, moved);
            this.tiers = copy;
        },

        setTierColor(clientId, color) {
            const tier = this.tiers.find((t) => t.client_id === clientId);
            if (tier) {
                tier.color = color;
            }
            this.colorPickerTierId = null;
        },

        addTextItem() {
            this.clientError = '';
            const label = this.newTextItem.trim();
            if (!label) {
                return;
            }
            if (this.items.length >= this.limits.maxItems) {
                this.clientError = `Maximum ${this.limits.maxItems} items allowed.`;
                return;
            }
            const item = {
                id: makeId('item'),
                label: label.slice(0, 80),
                tier_client_id: null,
                preview_url: null,
                upload_key: null,
                source_item_id: null,
            };
            this.items.push(item);
            this.newTextItem = '';
            this.selectedItemId = item.id;
        },

        async handleImageFiles(event) {
            const files = Array.from(event.target.files || []);
            event.target.value = '';
            await this.processImageFiles(files, { fromPaste: false, targetTierClientId: null });
        },

        handlePaste(event) {
            const files = extractClipboardImageFiles(event);
            if (files.length === 0) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            this.processImageFiles(files, { fromPaste: true, targetTierClientId: null });
        },

        async processImageFiles(rawFiles, { fromPaste = false, targetTierClientId = null } = {}) {
            this.clientError = '';
            const files = Array.from(rawFiles || []);
            if (!files.length) {
                return;
            }

            const maxBytes = (this.limits.maxUploadKb || 3072) * 1024;
            const maxMb = Math.round(maxBytes / 1024 / 1024);

            for (const rawFile of files) {
                if (!ALLOWED_IMAGE_TYPES.includes(rawFile.type)) {
                    this.clientError = 'Only JPEG, PNG, and WebP images are allowed.';
                    continue;
                }
                if (this.items.length >= this.limits.maxItems) {
                    this.clientError = `Maximum ${this.limits.maxItems} items allowed.`;
                    break;
                }
                if (this.imageTileCount >= this.limits.maxImages) {
                    this.clientError = `Maximum ${this.limits.maxImages} image tiles allowed.`;
                    break;
                }
                if (rawFile.size > maxBytes * 2) {
                    this.clientError = `${rawFile.name || 'Pasted image'} is too large (max ${maxMb} MB).`;
                    continue;
                }

                const processed = await downscaleTileFile(rawFile, 480);
                if (processed.size > maxBytes) {
                    this.clientError = `${rawFile.name || 'Pasted image'} exceeds the ${maxMb} MB tile limit.`;
                    continue;
                }

                const uploadKey = makeId('u');
                this.uploadFiles.set(uploadKey, processed);

                const isGenericPasteName = fromPaste && (!rawFile.name || /^(image|clipboard|pasted)(\.[^.]+)?$/i.test(rawFile.name));
                const baseName = isGenericPasteName
                    ? ''
                    : rawFile.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim();
                const previewUrl = URL.createObjectURL(processed);

                const item = {
                    id: makeId('item'),
                    label: baseName.slice(0, 80),
                    tier_client_id: targetTierClientId || null,
                    preview_url: previewUrl,
                    upload_key: uploadKey,
                    source_item_id: null,
                };
                this.items.push(item);
                this.selectedItemId = item.id;
            }

            this.syncFileInputs();
        },

        removeItem(itemId) {
            const item = this.items.find((it) => it.id === itemId);
            if (!item) {
                return;
            }
            if (item.upload_key) {
                this.uploadFiles.delete(item.upload_key);
                if (item.preview_url && item.preview_url.startsWith('blob:')) {
                    URL.revokeObjectURL(item.preview_url);
                }
                this.syncFileInputs();
            }
            this.items = this.items.filter((it) => it.id !== itemId);
            if (this.selectedItemId === itemId) {
                this.selectedItemId = null;
            }
        },

        selectItem(itemId) {
            this.selectedItemId = this.selectedItemId === itemId ? null : itemId;
        },

        moveItemToTier(itemId, tierClientId) {
            const idx = this.items.findIndex((it) => it.id === itemId);
            if (idx === -1) {
                return;
            }
            const [item] = this.items.splice(idx, 1);
            item.tier_client_id = tierClientId || null;
            this.items.push(item);
            this.selectedItemId = item.id;
        },

        shiftItemInTier(itemId, delta) {
            const item = this.items.find((it) => it.id === itemId);
            if (!item) {
                return;
            }
            const siblings = this.items.filter((it) => it.tier_client_id === item.tier_client_id);
            const posInGroup = siblings.findIndex((it) => it.id === itemId);
            const targetInGroup = posInGroup + delta;
            if (targetInGroup < 0 || targetInGroup >= siblings.length) {
                return;
            }

            const targetItem = siblings[targetInGroup];
            const indexA = this.items.indexOf(item);
            const indexB = this.items.indexOf(targetItem);
            if (indexA === -1 || indexB === -1) {
                return;
            }
            const copy = [...this.items];
            [copy[indexA], copy[indexB]] = [copy[indexB], copy[indexA]];
            this.items = copy;
        },

        onDragStart(event, itemId) {
            this.draggingItemId = itemId;
            this.selectedItemId = itemId;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', itemId);
            }
        },

        onDragEnd() {
            this.draggingItemId = null;
            this.dragOverTierId = undefined;
        },

        onDragOverTier(event, tierClientId) {
            event.preventDefault();
            this.dragOverTierId = tierClientId;
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = this.draggingItemId ? 'move' : 'copy';
            }
        },

        onDropOnTier(event, tierClientId) {
            event.preventDefault();
            if (!this.draggingItemId && event.dataTransfer?.files?.length > 0) {
                this.dragOverTierId = undefined;
                this.processImageFiles(event.dataTransfer.files, {
                    fromPaste: false,
                    targetTierClientId: tierClientId || null,
                });
                return;
            }
            const itemId = this.draggingItemId || event.dataTransfer?.getData('text/plain');
            this.draggingItemId = null;
            this.dragOverTierId = undefined;
            if (itemId) {
                this.moveItemToTier(itemId, tierClientId || null);
            }
        },

        onDropOnItem(event, targetItemId) {
            event.preventDefault();
            event.stopPropagation();
            const draggedId = this.draggingItemId || event.dataTransfer?.getData('text/plain');
            this.draggingItemId = null;
            this.dragOverTierId = undefined;
            if (!draggedId || draggedId === targetItemId) {
                return;
            }
            const dragIdx = this.items.findIndex((it) => it.id === draggedId);
            const targetIdx = this.items.findIndex((it) => it.id === targetItemId);
            if (dragIdx === -1 || targetIdx === -1) {
                return;
            }
            const copy = [...this.items];
            const [moved] = copy.splice(dragIdx, 1);
            moved.tier_client_id = copy[targetIdx >= dragIdx ? targetIdx - 1 : targetIdx]?.tier_client_id ?? null;
            const insertAt = copy.findIndex((it) => it.id === targetItemId);
            copy.splice(insertAt === -1 ? copy.length : insertAt, 0, moved);
            this.items = copy;
        },

        syncFileInputs() {
            const container = this.$refs.tierlistFileInputs;
            if (!container) {
                return;
            }
            container.innerHTML = '';
            for (const [key, file] of this.uploadFiles.entries()) {
                const input = document.createElement('input');
                input.type = 'file';
                input.name = `tierlist_images[${key}]`;
                input.className = 'hidden';
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
                container.appendChild(input);
            }
        },
    }));

    Alpine.data('tierListExport', ({ data }) => ({
        exporting: false,

        async downloadPng() {
            if (this.exporting || !data) {
                return;
            }
            this.exporting = true;

            try {
                const width = 1040;
                const pad = 28;
                const labelWidth = 112;
                const tileSize = 84;
                const gap = 8;
                const rowPad = 10;
                const contentWidth = width - pad * 2 - labelWidth - rowPad * 2;
                const colsPerRow = Math.max(1, Math.floor((contentWidth + gap) / (tileSize + gap)));

                const loadedImages = new Map();
                const imageUrls = [];
                for (const tier of data.tiers || []) {
                    for (const item of tier.items || []) {
                        if (item.imageUrl) {
                            imageUrls.push(item.imageUrl);
                        }
                    }
                }

                await Promise.all(imageUrls.map((url) => new Promise((resolve) => {
                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.onload = () => {
                        loadedImages.set(url, img);
                        resolve();
                    };
                    img.onerror = () => resolve();
                    img.src = url;
                })));

                const rowLayouts = (data.tiers || []).map((tier) => {
                    const count = (tier.items || []).length;
                    const lines = Math.max(1, Math.ceil(count / colsPerRow));
                    const height = Math.max(tileSize + rowPad * 2, lines * tileSize + (lines - 1) * gap + rowPad * 2);
                    return { tier, height };
                });

                const headerHeight = 68;
                const footerHeight = 36;
                const boardHeight = rowLayouts.reduce((sum, r) => sum + r.height + 4, 0);
                const totalHeight = pad + headerHeight + boardHeight + footerHeight + pad;

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = totalHeight;
                const ctx = canvas.getContext('2d');

                ctx.fillStyle = '#0c0e14';
                ctx.fillRect(0, 0, width, totalHeight);

                ctx.fillStyle = '#f8fafc';
                ctx.font = 'bold 22px system-ui, -apple-system, sans-serif';
                ctx.textBaseline = 'middle';
                const heading = (data.title || data.postTitle || 'Tier List').slice(0, 65);
                ctx.fillText(heading, pad, pad + 20);

                ctx.fillStyle = '#94a3b8';
                ctx.font = '13px system-ui, -apple-system, sans-serif';
                ctx.fillText(`t/${data.communityName || 'community'} · Twinkle Little Star`, pad, pad + 44);

                let y = pad + headerHeight;

                for (const { tier, height } of rowLayouts) {
                    ctx.fillStyle = '#151923';
                    ctx.fillRect(pad, y, width - pad * 2, height);

                    ctx.fillStyle = tier.bg || '#64748b';
                    ctx.fillRect(pad, y, labelWidth, height);

                    ctx.fillStyle = tier.fg || '#ffffff';
                    ctx.font = 'bold 18px system-ui, -apple-system, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText((tier.label || '').slice(0, 12), pad + labelWidth / 2, y + height / 2, labelWidth - 12);

                    ctx.textAlign = 'left';

                    const items = tier.items || [];
                    items.forEach((item, idx) => {
                        const col = idx % colsPerRow;
                        const row = Math.floor(idx / colsPerRow);
                        const tx = pad + labelWidth + rowPad + col * (tileSize + gap);
                        const ty = y + rowPad + row * (tileSize + gap);

                        ctx.save();
                        ctx.beginPath();
                        ctx.roundRect(tx, ty, tileSize, tileSize, 6);
                        ctx.clip();

                        const img = item.imageUrl ? loadedImages.get(item.imageUrl) : null;
                        if (img) {
                            const scale = Math.max(tileSize / img.width, tileSize / img.height);
                            const sw = tileSize / scale;
                            const sh = tileSize / scale;
                            const sx = (img.width - sw) / 2;
                            const sy = (img.height - sh) / 2;
                            ctx.drawImage(img, sx, sy, sw, sh, tx, ty, tileSize, tileSize);

                            if (item.label) {
                                ctx.fillStyle = 'rgba(10, 12, 18, 0.78)';
                                ctx.fillRect(tx, ty + tileSize - 20, tileSize, 20);
                                ctx.fillStyle = '#f8fafc';
                                ctx.font = 'bold 10px system-ui, -apple-system, sans-serif';
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'middle';
                                ctx.fillText(item.label.slice(0, 14), tx + tileSize / 2, ty + tileSize - 10, tileSize - 6);
                            }
                        } else {
                            ctx.fillStyle = '#1f2533';
                            ctx.fillRect(tx, ty, tileSize, tileSize);
                            ctx.strokeStyle = 'rgba(148, 163, 184, 0.3)';
                            ctx.strokeRect(tx, ty, tileSize, tileSize);

                            ctx.fillStyle = '#f1f5f9';
                            ctx.font = 'bold 11px system-ui, -apple-system, sans-serif';
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'middle';
                            const text = (item.label || '').slice(0, 26);
                            ctx.fillText(text, tx + tileSize / 2, ty + tileSize / 2, tileSize - 10);
                        }

                        ctx.restore();
                    });

                    y += height + 4;
                }

                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
                if (!blob) {
                    return;
                }
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `${(data.slug || 'tierlist')}.png`;
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);
            } finally {
                this.exporting = false;
            }
        },
    }));
}
