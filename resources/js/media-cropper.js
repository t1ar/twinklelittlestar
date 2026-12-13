const PRESETS = {
    'user-avatar': {
        width: 256,
        height: 256,
        aspect: 1,
        shape: 'circle',
        title: 'Crop Profile Picture',
        hint: 'Optimal: 256×256 px (1:1) · Saved as WebP',
    },
    'community-avatar': {
        width: 256,
        height: 256,
        aspect: 1,
        shape: 'rounded',
        title: 'Crop Community Avatar',
        hint: 'Optimal: 256×256 px (1:1) · Saved as WebP',
    },
    banner: {
        width: 1200,
        height: 300,
        aspect: 4,
        shape: 'banner',
        title: 'Crop Banner',
        hint: 'Optimal: 1200×300 px (4:1) · Saved as WebP',
    },
};

export function initMediaCropper() {
    const modal = document.getElementById('mediaCropperModal');
    const canvas = document.getElementById('mediaCropperCanvas');
    const titleEl = document.getElementById('mediaCropperTitle');
    const hintEl = document.getElementById('mediaCropperHint');
    const zoomInput = document.getElementById('mediaCropperZoom');
    const zoomValEl = document.getElementById('mediaCropperZoomVal');
    const rotateLeftBtn = document.getElementById('mediaCropperRotateLeft');
    const rotateRightBtn = document.getElementById('mediaCropperRotateRight');
    const resetBtn = document.getElementById('mediaCropperReset');
    const closeBtn = document.getElementById('closeMediaCropperBtn');
    const cancelBtn = document.getElementById('cancelMediaCropperBtn');
    const applyBtn = document.getElementById('applyMediaCropperBtn');

    if (!modal || !canvas) {
        return;
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    const skipInputs = new WeakSet();

    let activeInput = null;
    let activePreset = null;
    let activeImage = null;
    let objectUrl = null;
    let zoom = 1;
    let rotation = 0; // 0, 90, 180, 270
    let panX = 0;
    let panY = 0;
    let dragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let dragBasePanX = 0;
    let dragBasePanY = 0;

    function getRotatedSize() {
        if (!activeImage) return { w: 1, h: 1 };
        const odd = rotation === 90 || rotation === 270;
        return {
            w: odd ? activeImage.naturalHeight : activeImage.naturalWidth,
            h: odd ? activeImage.naturalWidth : activeImage.naturalHeight,
        };
    }

    function getCropBox() {
        const cw = canvas.width;
        const ch = canvas.height;
        const pad = 20;
        const maxW = cw - pad * 2;
        const maxH = ch - pad * 2;
        const aspect = activePreset?.aspect || 1;

        let boxW = maxW;
        let boxH = boxW / aspect;
        if (boxH > maxH) {
            boxH = maxH;
            boxW = boxH * aspect;
        }

        return {
            x: (cw - boxW) / 2,
            y: (ch - boxH) / 2,
            w: boxW,
            h: boxH,
        };
    }

    function getCoverScale(box) {
        const { w: imgW, h: imgH } = getRotatedSize();
        return Math.max(box.w / imgW, box.h / imgH);
    }

    function clampPan(box) {
        if (!activeImage) return;
        const { w: imgW, h: imgH } = getRotatedSize();
        const scale = getCoverScale(box) * zoom;
        const drawW = imgW * scale;
        const drawH = imgH * scale;
        const maxPanX = Math.max(0, (drawW - box.w) / 2);
        const maxPanY = Math.max(0, (drawH - box.h) / 2);

        panX = Math.max(-maxPanX, Math.min(maxPanX, panX));
        panY = Math.max(-maxPanY, Math.min(maxPanY, panY));
    }

    function drawRoundedRectPath(context, x, y, w, h, r) {
        const radius = Math.min(r, w / 2, h / 2);
        context.beginPath();
        context.moveTo(x + radius, y);
        context.lineTo(x + w - radius, y);
        context.quadraticCurveTo(x + w, y, x + w, y + radius);
        context.lineTo(x + w, y + h - radius);
        context.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
        context.lineTo(x + radius, y + h);
        context.quadraticCurveTo(x, y + h, x, y + h - radius);
        context.lineTo(x, y + radius);
        context.quadraticCurveTo(x, y, x + radius, y);
        context.closePath();
    }

    function render() {
        if (!activeImage || !activePreset) return;

        const box = getCropBox();
        clampPan(box);

        const cw = canvas.width;
        const ch = canvas.height;
        ctx.clearRect(0, 0, cw, ch);

        ctx.fillStyle = '#060914';
        ctx.fillRect(0, 0, cw, ch);

        const scale = getCoverScale(box) * zoom;
        const centerX = cw / 2 + panX;
        const centerY = ch / 2 + panY;

        ctx.save();
        ctx.translate(centerX, centerY);
        ctx.rotate((rotation * Math.PI) / 180);
        ctx.scale(scale, scale);
        ctx.drawImage(
            activeImage,
            -activeImage.naturalWidth / 2,
            -activeImage.naturalHeight / 2
        );
        ctx.restore();

        // Darkened mask outside crop frame
        ctx.save();
        ctx.fillStyle = 'rgba(6, 9, 20, 0.72)';
        ctx.beginPath();
        ctx.rect(0, 0, cw, ch);
        if (activePreset.shape === 'circle') {
            const radius = Math.min(box.w, box.h) / 2;
            ctx.moveTo(box.x + box.w / 2 + radius, box.y + box.h / 2);
            ctx.arc(box.x + box.w / 2, box.y + box.h / 2, radius, 0, Math.PI * 2, true);
        } else {
            const r = activePreset.shape === 'rounded' ? 24 : 10;
            // Counter-clockwise cutout
            ctx.moveTo(box.x + r, box.y);
            ctx.lineTo(box.x, box.y + r);
            ctx.lineTo(box.x, box.y + box.h - r);
            ctx.quadraticCurveTo(box.x, box.y + box.h, box.x + r, box.y + box.h);
            ctx.lineTo(box.x + box.w - r, box.y + box.h);
            ctx.quadraticCurveTo(box.x + box.w, box.y + box.h, box.x + box.w, box.y + box.h - r);
            ctx.lineTo(box.x + box.w, box.y + r);
            ctx.quadraticCurveTo(box.x + box.w, box.y, box.x + box.w - r, box.y);
            ctx.closePath();
        }
        ctx.fill('evenodd');
        ctx.restore();

        // Gold border around crop frame
        ctx.save();
        ctx.strokeStyle = '#E8C97F';
        ctx.lineWidth = 2;
        if (activePreset.shape === 'circle') {
            ctx.beginPath();
            ctx.arc(box.x + box.w / 2, box.y + box.h / 2, Math.min(box.w, box.h) / 2, 0, Math.PI * 2);
            ctx.stroke();
        } else {
            const r = activePreset.shape === 'rounded' ? 24 : 10;
            drawRoundedRectPath(ctx, box.x, box.y, box.w, box.h, r);
            ctx.stroke();
        }
        ctx.restore();

        if (zoomValEl) {
            zoomValEl.textContent = `${zoom.toFixed(1)}×`;
        }
    }

    function sizeCanvas() {
        const isBanner = activePreset?.shape === 'banner';
        canvas.width = 560;
        canvas.height = isBanner ? 240 : 340;
    }

    function resetAdjustments() {
        zoom = 1;
        rotation = 0;
        panX = 0;
        panY = 0;
        if (zoomInput) zoomInput.value = '1';
        render();
    }

    function cleanupObjectUrl() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    }

    function closeCropper(clearInput) {
        if (clearInput && activeInput) {
            skipInputs.add(activeInput);
            activeInput.value = '';
            skipInputs.delete(activeInput);
        }
        cleanupObjectUrl();
        activeInput = null;
        activePreset = null;
        activeImage = null;
        dragging = false;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function openCropper(input, file, preset) {
        cleanupObjectUrl();
        activeInput = input;
        activePreset = preset;

        if (titleEl) titleEl.textContent = preset.title;
        if (hintEl) hintEl.textContent = preset.hint;

        objectUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            activeImage = img;
            sizeCanvas();
            zoom = 1;
            rotation = 0;
            panX = 0;
            panY = 0;
            if (zoomInput) zoomInput.value = '1';
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            render();
        };
        img.onerror = () => {
            closeCropper(false);
        };
        img.src = objectUrl;
    }

    function updatePreview(input, blob, preset) {
        if (!input.id) return;

        const previewWrap = document.querySelector(`[data-crop-preview-for="${CSS.escape(input.id)}"]`);
        if (previewWrap) {
            const imgEl = previewWrap.querySelector('img');
            const metaEl = previewWrap.querySelector('[data-crop-meta]');
            if (imgEl) {
                const oldUrl = imgEl.dataset.blobUrl;
                if (oldUrl) URL.revokeObjectURL(oldUrl);
                const nextUrl = URL.createObjectURL(blob);
                imgEl.dataset.blobUrl = nextUrl;
                imgEl.src = nextUrl;
            }
            if (metaEl) {
                const kb = Math.max(1, Math.round(blob.size / 1024));
                metaEl.textContent = `${preset.width}×${preset.height} · ${kb} KB`;
            }
            previewWrap.classList.remove('hidden');
        }

        const removeCheckbox = document.querySelector(`[data-crop-remove-for="${CSS.escape(input.id)}"]`);
        if (removeCheckbox) {
            removeCheckbox.checked = false;
        }
    }

    function exportCroppedFile() {
        if (!activeImage || !activePreset || !activeInput) return;

        const box = getCropBox();
        clampPan(box);

        const outCanvas = document.createElement('canvas');
        outCanvas.width = activePreset.width;
        outCanvas.height = activePreset.height;
        const outCtx = outCanvas.getContext('2d');
        if (!outCtx) {
            closeCropper(false);
            return;
        }

        const stageScale = getCoverScale(box) * zoom;
        const outputRatio = activePreset.width / box.w;
        const finalScale = stageScale * outputRatio;
        const outCenterX = activePreset.width / 2 + panX * outputRatio;
        const outCenterY = activePreset.height / 2 + panY * outputRatio;

        outCtx.translate(outCenterX, outCenterY);
        outCtx.rotate((rotation * Math.PI) / 180);
        outCtx.scale(finalScale, finalScale);
        outCtx.drawImage(
            activeImage,
            -activeImage.naturalWidth / 2,
            -activeImage.naturalHeight / 2
        );

        const inputRef = activeInput;
        const presetRef = activePreset;

        const finishExport = (blob, ext, mime) => {
            if (!blob) {
                closeCropper(false);
                return;
            }
            const fileName = `${presetRef.shape === 'banner' ? 'banner' : 'avatar'}.${ext}`;
            const croppedFile = new File([blob], fileName, {
                type: mime,
                lastModified: Date.now(),
            });

            if (typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(croppedFile);
                skipInputs.add(inputRef);
                inputRef.files = dt.files;
                skipInputs.delete(inputRef);
            }

            updatePreview(inputRef, blob, presetRef);
            closeCropper(false);
        };

        outCanvas.toBlob(
            (webpBlob) => {
                if (webpBlob && webpBlob.type === 'image/webp') {
                    finishExport(webpBlob, 'webp', 'image/webp');
                    return;
                }
                outCanvas.toBlob(
                    (jpegBlob) => finishExport(jpegBlob, 'jpg', 'image/jpeg'),
                    'image/jpeg',
                    0.85
                );
            },
            'image/webp',
            0.82
        );
    }

    document.addEventListener('change', (e) => {
        const input = e.target.closest('input[type="file"][data-crop-kind]');
        if (!input || skipInputs.has(input)) return;

        const file = input.files?.[0];
        if (!file || !file.type.startsWith('image/')) return;

        const kind = input.getAttribute('data-crop-kind');
        const preset = PRESETS[kind];
        if (!preset) return;

        openCropper(input, file, preset);
    });

    canvas.addEventListener('pointerdown', (e) => {
        if (!activeImage) return;
        dragging = true;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
        dragBasePanX = panX;
        dragBasePanY = panY;
        canvas.setPointerCapture(e.pointerId);
    });

    canvas.addEventListener('pointermove', (e) => {
        if (!dragging || !activeImage) return;
        const rect = canvas.getBoundingClientRect();
        const scaleX = rect.width > 0 ? canvas.width / rect.width : 1;
        const scaleY = rect.height > 0 ? canvas.height / rect.height : 1;
        panX = dragBasePanX + (e.clientX - dragStartX) * scaleX;
        panY = dragBasePanY + (e.clientY - dragStartY) * scaleY;
        render();
    });

    canvas.addEventListener('pointerup', (e) => {
        if (!dragging) return;
        dragging = false;
        if (canvas.hasPointerCapture(e.pointerId)) {
            canvas.releasePointerCapture(e.pointerId);
        }
    });

    canvas.addEventListener('wheel', (e) => {
        if (!activeImage) return;
        e.preventDefault();
        const delta = e.deltaY < 0 ? 0.1 : -0.1;
        zoom = Math.max(1, Math.min(3, Number((zoom + delta).toFixed(2))));
        if (zoomInput) zoomInput.value = String(zoom);
        render();
    }, { passive: false });

    zoomInput?.addEventListener('input', () => {
        zoom = Math.max(1, Math.min(3, Number(zoomInput.value) || 1));
        render();
    });

    rotateLeftBtn?.addEventListener('click', () => {
        rotation = (rotation + 270) % 360;
        panX = 0;
        panY = 0;
        render();
    });

    rotateRightBtn?.addEventListener('click', () => {
        rotation = (rotation + 90) % 360;
        panX = 0;
        panY = 0;
        render();
    });

    resetBtn?.addEventListener('click', resetAdjustments);
    closeBtn?.addEventListener('click', () => closeCropper(true));
    cancelBtn?.addEventListener('click', () => closeCropper(true));
    applyBtn?.addEventListener('click', exportCroppedFile);

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeCropper(true);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            e.stopPropagation();
            closeCropper(true);
        }
    });
}
