<script>
window.simpelFormMixin = function (config) {
    const baseObj = {
        step: 1,
        totalSteps: config.totalSteps || 1,
        wizardSteps: config.wizardSteps || [],
        submitting: false,
        errors: {},
        form: Object.assign({
            nik: '',
            nama: '',
            no_hp: '',
            email: '',
            desa_pilihan: '',
            desa_lain: '',
            alamat: '',
            rt: '',
            rw: '',
            hubungan_pemohon: config.defaultHubungan || 'diri_sendiri',
        }, config.initialForm || {}),

        fieldError(key) {
            return (this.errors[key] && this.errors[key][0]) || '';
        },

        validateStepContainer(stepNo) {
            const container = this.totalSteps > 1
                ? this.$refs['step' + stepNo]
                : this.$refs.mainForm;
            if (!container) return true;

            const elements = container.querySelectorAll('input, select, textarea');
            for (const el of elements) {
                if (el.offsetParent === null) continue;
                if (typeof el.checkValidity === 'function' && !el.checkValidity()) {
                    el.reportValidity();
                    return false;
                }
            }

            if (typeof config.validateStep === 'function') {
                const msg = config.validateStep(stepNo, this);
                if (msg) {
                    Swal.fire({
                        title: 'Periksa Isian Langkah ' + stepNo,
                        text: msg,
                        icon: 'warning',
                        confirmButtonColor: '#5c0c16',
                    });
                    return false;
                }
            }

            return true;
        },

        nextStep() {
            if (!this.validateStepContainer(this.step)) return;
            if (this.step < this.totalSteps) {
                this.step++;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        prevStep() {
            if (this.step > 1) {
                this.step--;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        async goToStep(target) {
            if (target < 1 || target > this.totalSteps) return;
            if (target <= this.step) {
                this.step = target;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            for (let s = this.step; s < target; s++) {
                this.step = s;
                await this.$nextTick();
                if (!this.validateStepContainer(s)) return;
            }
            this.step = target;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        async submitForm(event) {
            const formEl = event.target;

            if (this.totalSteps > 1) {
                for (let s = 1; s <= this.totalSteps; s++) {
                    this.step = s;
                    await this.$nextTick();
                    if (!this.validateStepContainer(s)) return;
                }
            } else {
                if (!this.validateStepContainer(1)) return;
            }

            const confirm = await Swal.fire({
                title: config.confirmTitle || 'Kirim Pengajuan Layanan?',
                html: `<p class="text-sm text-slate-600">${config.confirmText || 'Pastikan data pemohon, rincian layanan, dan berkas unggahan sudah benar. Dokumen asli wajib dibawa saat verifikasi di loket.'}</p>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Kirim Pengajuan',
                cancelButtonText: 'Periksa Kembali',
                reverseButtons: true,
            });

            if (!confirm.isConfirmed) return;

            this.submitting = true;
            this.errors = {};

            Swal.fire({
                title: 'Mengirim Pengajuan...',
                text: 'Mohon tunggu, berkas sedang diunggah.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => Swal.showLoading(),
            });

            try {
                const formData = new FormData(formEl);
                const res = await fetch(formEl.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: formData,
                });

                const json = await res.json();

                if (!res.ok) {
                    this.errors = json.errors || {};
                    const firstKey = Object.keys(this.errors)[0];
                    if (firstKey && this.totalSteps > 1 && typeof config.stepForField === 'function') {
                        this.step = config.stepForField(firstKey);
                    }
                    const firstErr = Object.values(this.errors).flat()[0] || json.message || 'Gagal mengirim pengajuan.';
                    await Swal.fire({
                        title: 'Periksa Isian Formulir',
                        text: firstErr,
                        icon: 'error',
                        confirmButtonColor: '#5c0c16',
                    });
                    return;
                }

                const data = json.data || {};
                const extraNote = typeof config.buildExtraNote === 'function' ? config.buildExtraNote(data) : '';
                const hasPrint = Boolean(data.print_url);

                const swalOpts = {
                    title: 'Pengajuan Berhasil Dikirim!',
                    icon: 'success',
                    html: `
                        <div class="text-left space-y-2 text-sm">
                            <p class="text-slate-600">Simpan nomor registrasi dan kode lacak berikut untuk memantau progres berkas Anda:</p>
                            <div class="bg-slate-100 rounded-xl p-3 font-mono text-xs space-y-1">
                                <div><span class="text-slate-500">No. Registrasi:</span> <strong class="text-slate-900">${data.nomor_registrasi}</strong></div>
                                <div><span class="text-slate-500">Kode Lacak:</span> <strong class="text-emerald-700">${data.kode_lacak}</strong></div>
                            </div>
                            ${extraNote}
                        </div>
                    `,
                    showCancelButton: true,
                    cancelButtonColor: '#64748b',
                    cancelButtonText: 'Kembali ke Simpel',
                };

                if (hasPrint) {
                    swalOpts.showDenyButton = true;
                    swalOpts.confirmButtonColor = '#059669';
                    swalOpts.denyButtonColor = '#5c0c16';
                    swalOpts.confirmButtonText = config.printLabel || 'Cetak Formulir';
                    swalOpts.denyButtonText = 'Lacak Berkas';
                } else {
                    swalOpts.confirmButtonColor = '#059669';
                    swalOpts.confirmButtonText = 'Lacak Berkas Sekarang';
                }

                const result = await Swal.fire(swalOpts);

                if (hasPrint) {
                    if (result.isConfirmed) {
                        window.open(data.print_url, '_blank');
                        window.location.href = data.track_url;
                    } else if (result.isDenied) {
                        window.location.href = data.track_url;
                    } else {
                        window.location.href = config.indexUrl;
                    }
                } else {
                    if (result.isConfirmed) {
                        window.location.href = data.track_url;
                    } else {
                        window.location.href = config.indexUrl;
                    }
                }
            } catch (err) {
                await Swal.fire({
                    title: 'Terjadi Kesalahan Jaringan',
                    text: 'Tidak dapat terhubung ke server. Silakan coba beberapa saat lagi.',
                    icon: 'error',
                    confirmButtonColor: '#5c0c16',
                });
            } finally {
                this.submitting = false;
            }
        },
    };

    const extra = typeof config.extraData === 'function' ? config.extraData() : (config.extraData || {});
    Object.defineProperties(baseObj, Object.getOwnPropertyDescriptors(extra));
    return baseObj;
};
</script>

