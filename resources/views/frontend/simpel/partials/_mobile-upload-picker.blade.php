<!-- Android / Mobile Camera & Gallery Upload Picker Sheet -->
<div id="simpel-mobile-upload-sheet"
     class="fixed inset-0 z-[9999] hidden items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-[2px] p-0 sm:p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="simpel-upload-sheet-title">

    <!-- Persistent helper inputs in DOM so Android WebView/Chrome never GCs them while Camera app is active -->
    <input id="simpel-camera-helper-input"
           type="file"
           accept="image/*"
           capture="environment"
           data-simpel-helper-input="1"
           tabindex="-1"
           class="sr-only" />

    <input id="simpel-gallery-helper-input"
           type="file"
           accept="image/*"
           data-simpel-helper-input="1"
           tabindex="-1"
           class="sr-only" />

    <div id="simpel-mobile-upload-panel"
         class="w-full sm:max-w-sm bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-slate-200 p-5 space-y-3.5">
        <div class="w-10 h-1.5 rounded-full bg-slate-200 mx-auto sm:hidden"></div>

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 id="simpel-upload-sheet-title" class="text-sm font-extrabold text-slate-900">
                    Pilih Sumber Upload Berkas
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Ambil foto langsung dari kamera atau pilih dari galeri/penyimpanan ponsel
                </p>
            </div>
            <button type="button"
                    id="simpel-upload-close-btn"
                    aria-label="Tutup"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="space-y-2 pt-1">
            <!-- Opsi 1: Kamera Ponsel -->
            <button type="button"
                    id="simpel-pick-camera-btn"
                    class="w-full flex items-center gap-3.5 p-3.5 rounded-2xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100/80 active:scale-[0.99] transition text-left cursor-pointer">
                <span class="w-11 h-11 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-base shadow-sm flex-shrink-0">
                    <i class="fa-solid fa-camera"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-extrabold text-slate-900">Ambil dari Kamera</span>
                    <span class="block text-[11px] text-slate-600 leading-snug">Foto langsung dokumen asli dengan kamera ponsel</span>
                </span>
                <i class="fa-solid fa-chevron-right text-xs text-emerald-700"></i>
            </button>

            <!-- Opsi 2: Galeri Foto Ponsel -->
            <button type="button"
                    id="simpel-pick-gallery-btn"
                    class="w-full flex items-center gap-3.5 p-3.5 rounded-2xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100/80 active:scale-[0.99] transition text-left cursor-pointer">
                <span class="w-11 h-11 rounded-xl bg-sky-600 text-white flex items-center justify-center text-base shadow-sm flex-shrink-0">
                    <i class="fa-solid fa-images"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-extrabold text-slate-900">Buka Galeri Ponsel</span>
                    <span class="block text-[11px] text-slate-600 leading-snug">Pilih foto dokumen (JPG / PNG) dari galeri</span>
                </span>
                <i class="fa-solid fa-chevron-right text-xs text-sky-700"></i>
            </button>

            <!-- Opsi 3: Dokumen PDF / File Manager -->
            <button type="button"
                    id="simpel-pick-document-btn"
                    class="w-full flex items-center gap-3.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-slate-100 active:scale-[0.99] transition text-left cursor-pointer">
                <span class="w-11 h-11 rounded-xl bg-slate-800 text-white flex items-center justify-center text-base shadow-sm flex-shrink-0">
                    <i class="fa-solid fa-file-pdf"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-extrabold text-slate-900">Pilih File PDF / Dokumen</span>
                    <span class="block text-[11px] text-slate-600 leading-snug">Telusuri berkas PDF atau gambar di penyimpanan</span>
                </span>
                <i class="fa-solid fa-chevron-right text-xs text-slate-500"></i>
            </button>
        </div>

        <button type="button"
                id="simpel-upload-cancel-btn"
                class="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
            Batal
        </button>
    </div>
</div>

<script>
(function () {
    if (window.__simpelMobileUploadInitialized) return;
    window.__simpelMobileUploadInitialized = true;

    const MAX_TARGET_BYTES = 1800 * 1024; // ~1.8 MB agar aman di bawah batas server 2048 KB
    const MAX_DIMENSION = 2000;

    let activeTargetInput = null;

    function isMobileGadget() {
        const ua = navigator.userAgent || '';
        if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(ua)) {
            return true;
        }
        if (navigator.maxTouchPoints && navigator.maxTouchPoints > 1 && window.innerWidth <= 1024) {
            return true;
        }
        return !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches && window.innerWidth <= 1024);
    }

    function getElements() {
        return {
            sheet: document.getElementById('simpel-mobile-upload-sheet'),
            cameraInput: document.getElementById('simpel-camera-helper-input'),
            galleryInput: document.getElementById('simpel-gallery-helper-input'),
            cameraBtn: document.getElementById('simpel-pick-camera-btn'),
            galleryBtn: document.getElementById('simpel-pick-gallery-btn'),
            docBtn: document.getElementById('simpel-pick-document-btn'),
            closeBtn: document.getElementById('simpel-upload-close-btn'),
            cancelBtn: document.getElementById('simpel-upload-cancel-btn'),
        };
    }

    function openSheetFor(inputEl) {
        const { sheet, docBtn } = getElements();
        if (!sheet) return false;
        activeTargetInput = inputEl;

        // Sembunyikan opsi PDF apabila input hanya menerima khusus gambar murni tanpa PDF
        const acceptAttr = (inputEl.getAttribute('accept') || '').toLowerCase();
        const allowsPdf = !acceptAttr || acceptAttr.includes('pdf') || acceptAttr.includes('*/*');
        if (docBtn) {
            docBtn.style.display = allowsPdf ? '' : 'none';
        }

        sheet.classList.remove('hidden');
        sheet.classList.add('flex');
        return true;
    }

    function closeSheet() {
        const { sheet } = getElements();
        if (!sheet) return;
        sheet.classList.add('hidden');
        sheet.classList.remove('flex');
    }

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function compressImageIfNeeded(file) {
        return new Promise((resolve) => {
            if (!file || !file.type || !file.type.startsWith('image/') || file.size <= MAX_TARGET_BYTES) {
                resolve(file);
                return;
            }

            const img = new Image();
            const objectUrl = URL.createObjectURL(file);

            img.onload = function () {
                URL.revokeObjectURL(objectUrl);
                let width = img.naturalWidth || img.width;
                let height = img.naturalHeight || img.height;

                if (width > MAX_DIMENSION || height > MAX_DIMENSION) {
                    const ratio = Math.min(MAX_DIMENSION / width, MAX_DIMENSION / height);
                    width = Math.round(width * ratio);
                    height = Math.round(height * ratio);
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                if (!ctx) {
                    resolve(file);
                    return;
                }

                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(img, 0, 0, width, height);

                canvas.toBlob(function (blob) {
                    if (!blob || blob.size >= file.size) {
                        resolve(file);
                        return;
                    }
                    const baseName = (file.name || 'kamera_dokumen').replace(/\.[^.]+$/, '');
                    const compressedFile = new File([blob], baseName + '.jpg', {
                        type: 'image/jpeg',
                        lastModified: Date.now(),
                    });
                    resolve(compressedFile);
                }, 'image/jpeg', 0.82);
            };

            img.onerror = function () {
                URL.revokeObjectURL(objectUrl);
                resolve(file);
            };

            img.src = objectUrl;
        });
    }

    function renderSelectedBadge(targetInput, file) {
        if (!targetInput || !targetInput.parentElement || !file) return;
        let badge = targetInput.parentElement.querySelector('[data-simpel-picked-info]');
        if (!badge) {
            badge = document.createElement('p');
            badge.setAttribute('data-simpel-picked-info', '1');
            badge.className = 'text-[11px] font-semibold text-emerald-700 mt-1 flex items-center gap-1';
            targetInput.insertAdjacentElement('afterend', badge);
        }
        badge.textContent = '✓ Berkas dipilih: ' + file.name + ' (' + formatSize(file.size) + ')';
    }

    async function transferPickedFile(helperInput) {
        const rawFile = helperInput && helperInput.files && helperInput.files[0];
        const target = activeTargetInput;
        if (!rawFile || !target) return;

        const finalFile = await compressImageIfNeeded(rawFile);

        try {
            const dt = new DataTransfer();
            dt.items.add(finalFile);
            target.files = dt.files;
            target.dispatchEvent(new Event('input', { bubbles: true }));
            target.dispatchEvent(new Event('change', { bubbles: true }));
            renderSelectedBadge(target, finalFile);
        } catch (e) {
            console.error('Gagal menyalin berkas dari kamera/galeri:', e);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const els = getElements();
        if (!els.sheet) return;

        // Intersep klik semua input[type="file"] ketika dibuka dari gadget Android / ponsel
        document.addEventListener('click', function (e) {
            const target = e.target;
            if (!target || target.tagName !== 'INPUT' || target.type !== 'file') return;
            if (target.dataset.simpelHelperInput === '1') return;
            if (target.disabled) return;

            if (target.dataset.bypassMobilePicker === '1') {
                delete target.dataset.bypassMobilePicker;
                return;
            }

            if (isMobileGadget()) {
                e.preventDefault();
                openSheetFor(target);
            }
        });

        // Update badge juga bila user memilih via file picker standar
        document.addEventListener('change', function (e) {
            const target = e.target;
            if (!target || target.tagName !== 'INPUT' || target.type !== 'file') return;
            if (target.dataset.simpelHelperInput === '1') return;
            if (target.files && target.files[0]) {
                renderSelectedBadge(target, target.files[0]);
            }
        });

        // Klik Ambil dari Kamera (sinkron di dalam event gesture user agar diizinkan Android Chrome)
        els.cameraBtn.addEventListener('click', function () {
            if (!els.cameraInput || !activeTargetInput) return;
            els.cameraInput.value = '';
            els.cameraInput.click();
            closeSheet();
        });

        // Klik Buka Galeri Ponsel
        els.galleryBtn.addEventListener('click', function () {
            if (!els.galleryInput || !activeTargetInput) return;
            els.galleryInput.value = '';
            els.galleryInput.click();
            closeSheet();
        });

        // Klik Pilih File PDF / Dokumen
        els.docBtn.addEventListener('click', function () {
            const target = activeTargetInput;
            closeSheet();
            if (!target) return;
            target.dataset.bypassMobilePicker = '1';
            target.click();
        });

        els.cameraInput.addEventListener('change', function () {
            transferPickedFile(els.cameraInput);
        });

        els.galleryInput.addEventListener('change', function () {
            transferPickedFile(els.galleryInput);
        });

        els.closeBtn.addEventListener('click', closeSheet);
        els.cancelBtn.addEventListener('click', closeSheet);
        els.sheet.addEventListener('click', function (e) {
            if (e.target === els.sheet) closeSheet();
        });
    });
})();
</script>
