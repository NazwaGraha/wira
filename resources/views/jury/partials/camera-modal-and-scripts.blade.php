@php
    $cameraTeam = $cameraTeam ?? $activeTeam ?? null;
@endphp

<!-- ================= MODAL BIDIK KAMERA SMARTPHONE (DEPAN & BELAKANG + FALLBACK HP JADUL) ================= -->
<div id="camera-modal" class="fixed inset-0 bg-slate-950 z-50 flex flex-col justify-between hidden">
    <!-- Top Bar Modal Kamera -->
    <div class="p-4 pt-3 flex items-center justify-between border-b border-slate-800 bg-black/70 text-white z-10">
        <button type="button" onclick="closeCameraModal()" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-sm text-white">
            ✕
        </button>
        <div class="text-center">
            <span class="text-[10px] uppercase tracking-wider text-rose-400 font-bold block">Kamera HP Aktif</span>
            <span class="text-xs font-black text-white truncate max-w-[200px] block">
                {{ $cameraTeam ? ($cameraTeam->order_number ?: $cameraTeam->team_label) . ' • ' . ($cameraTeam->school_name ?? $cameraTeam->team_name) : 'Regu' }}
            </span>
        </div>
        <button type="button" onclick="flipCamera()" class="px-2.5 py-1.5 rounded-full bg-slate-800 border border-slate-700 text-[10px] font-bold text-emerald-300 flex items-center gap-1 active:scale-95">
            <i class="fa-solid fa-camera-rotate"></i>
            <span id="flip-top-label">Depan</span>
        </button>
    </div>

    <!-- Live Viewfinder Video Stream -->
    <div class="relative flex-1 m-3 rounded-3xl overflow-hidden border-2 border-slate-700 bg-black flex items-center justify-center">
        <video id="camera-video" autoplay playsinline webkit-playsinline muted class="w-full h-full object-cover"></video>
        <canvas id="camera-canvas" class="hidden"></canvas>

        <div id="camera-flash" class="absolute inset-0 bg-white opacity-0 pointer-events-none transition-opacity duration-150"></div>

        <div class="absolute top-3 left-3 flex items-center gap-1.5">
            <span id="camera-facing-badge" class="text-[9px] font-mono bg-black/75 text-emerald-400 px-2.5 py-1 rounded-full border border-emerald-400/40 font-bold">
                ● KAMERA BELAKANG
            </span>
        </div>

        <div id="camera-uploading" class="absolute inset-0 bg-black/75 flex flex-col items-center justify-center gap-2 text-white hidden z-20">
            <i class="fa-solid fa-spinner fa-spin text-3xl text-emerald-400"></i>
            <span class="text-xs font-bold">Mengompresi &amp; Menyimpan Foto...</span>
        </div>
    </div>

    <!-- Bottom Controls Shutter -->
    <div class="p-5 pb-7 bg-black/85 border-t border-slate-800 flex items-center justify-around z-10" style="padding-bottom: calc(1.75rem + env(safe-area-inset-bottom, 0px));">
        <label for="fallback-camera-input" onclick="closeCameraModal()" class="w-14 h-12 rounded-2xl bg-slate-800 border border-slate-700 flex flex-col items-center justify-center text-[9px] text-slate-200 active:scale-95 transition cursor-pointer">
            <i class="fa-solid fa-mobile-screen-button text-base text-emerald-400"></i>
            <span>HP Blkg</span>
        </label>

        <button type="button" id="btn-shutter" onclick="capturePhoto()" class="w-20 h-20 rounded-full bg-white p-1.5 shadow-2xl flex items-center justify-center active:scale-90 transition ring-4 ring-rose-500/40 cursor-pointer">
            <div class="w-full h-full rounded-full border-2 border-black flex items-center justify-center bg-gradient-to-tr from-rose-600 to-red-500">
                <i class="fa-solid fa-camera text-white text-2xl"></i>
            </div>
        </button>

        <button type="button" id="btn-flip" onclick="flipCamera()" class="w-14 h-12 rounded-2xl bg-slate-800 border border-slate-700 flex flex-col items-center justify-center text-[9px] text-slate-200 active:scale-95 transition">
            <i class="fa-solid fa-camera-rotate text-base text-sky-400"></i>
            <span id="flip-label">Depan</span>
        </button>
    </div>
</div>

<script>
    (function() {
        var CAMERA_CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
        var CAMERA_TEAM_ID = {{ $cameraTeam ? (int) $cameraTeam->id : 'null' }};
        var CAMERA_UPLOAD_URL = '{{ route("jury.upload-photo") }}';
        var CAMERA_DELETE_BASE = '{{ url("/juri/foto") }}';

        var currentStream = null;
        var currentFacingMode = 'environment';
        var availableVideoDevices = [];
        var isCapturingPhoto = false;
        var isLowEndDevice = (typeof navigator.deviceMemory === 'number' && navigator.deviceMemory <= 2)
            || (typeof navigator.hardwareConcurrency === 'number' && navigator.hardwareConcurrency <= 4)
            || (window.screen && Math.min(window.screen.width || 999, window.screen.height || 999) <= 380);

        function parseCameraJsonResponse(res) {
            return res.text().then(function(text) {
                var data = null;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    data = null;
                }
                if (!res.ok) {
                    if (res.status === 419) {
                        throw new Error('Sesi login telah habis (419). Muat ulang halaman lalu coba lagi.');
                    }
                    if (res.status === 413) {
                        throw new Error('Ukuran foto terlalu besar (413). Silakan coba jepret ulang.');
                    }
                    throw new Error((data && data.message) ? data.message : ('Gagal menyimpan foto (HTTP ' + res.status + ').'));
                }
                return data || { success: false, message: 'Respons server tidak valid.' };
            });
        }

        function getLegacyUserMedia(constraints) {
            if (navigator.mediaDevices && typeof navigator.mediaDevices.getUserMedia === 'function') {
                return navigator.mediaDevices.getUserMedia(constraints);
            }
            var legacy = navigator.getUserMedia || navigator.webkitGetUserMedia || navigator.mozGetUserMedia || navigator.msGetUserMedia;
            if (!legacy) {
                return Promise.reject(new Error('Browser tidak mendukung kamera WebRTC'));
            }
            return new Promise(function(resolve, reject) {
                legacy.call(navigator, constraints, resolve, reject);
            });
        }

        function triggerNativeFallback(facing) {
            var inputId = (facing === 'user') ? 'native-camera-front-input' : 'fallback-camera-input';
            var el = document.getElementById(inputId);
            if (el) el.click();
        }

        function setInlineStatus(show, msg) {
            var box = document.getElementById('inline-upload-status');
            var txt = document.getElementById('inline-upload-status-text');
            if (!box) return;
            if (show) {
                if (txt && msg) txt.textContent = msg;
                box.classList.remove('hidden');
            } else {
                box.classList.add('hidden');
            }
        }

        window.openCameraModal = function() {
            if (!CAMERA_TEAM_ID) {
                alert('Pilih regu terlebih dahulu sebelum mengambil foto.');
                return;
            }

            var hasWebRtc = (navigator.mediaDevices && typeof navigator.mediaDevices.getUserMedia === 'function')
                || !!(navigator.getUserMedia || navigator.webkitGetUserMedia || navigator.mozGetUserMedia);

            if (!hasWebRtc) {
                triggerNativeFallback(currentFacingMode);
                return;
            }

            var modal = document.getElementById('camera-modal');
            if (modal) modal.classList.remove('hidden');

            startCameraStream();
        };

        window.closeCameraModal = function() {
            stopCameraStream();
            var modal = document.getElementById('camera-modal');
            if (modal) modal.classList.add('hidden');
        };

        function findDeviceForFacing(facing) {
            if (!availableVideoDevices || availableVideoDevices.length < 2) return null;
            var wantFront = (facing === 'user');
            for (var i = 0; i < availableVideoDevices.length; i++) {
                var dev = availableVideoDevices[i];
                var lbl = (dev.label || '').toLowerCase();
                var isFront = lbl.indexOf('front') !== -1 || lbl.indexOf('user') !== -1 || lbl.indexOf('selfie') !== -1 || lbl.indexOf('depan') !== -1 || lbl.indexOf('facetime') !== -1;
                var isBack = lbl.indexOf('back') !== -1 || lbl.indexOf('rear') !== -1 || lbl.indexOf('environment') !== -1 || lbl.indexOf('belakang') !== -1;
                if (wantFront && isFront) return dev.deviceId;
                if (!wantFront && isBack) return dev.deviceId;
            }
            return null;
        }

        function startCameraStream() {
            stopCameraStream();
            var video = document.getElementById('camera-video');
            if (!video) return;

            video.muted = true;
            video.playsInline = true;
            video.setAttribute('playsinline', 'true');
            video.setAttribute('webkit-playsinline', 'true');
            video.setAttribute('muted', 'true');

            var targetFacing = currentFacingMode;
            var matchedDeviceId = findDeviceForFacing(targetFacing);

            var idealW = isLowEndDevice ? 640 : 1280;
            var idealH = isLowEndDevice ? 480 : 960;
            var attempts = [];
            if (matchedDeviceId) {
                attempts.push({ audio: false, video: { deviceId: { exact: matchedDeviceId }, width: { ideal: idealW }, height: { ideal: idealH } } });
            }
            attempts.push({ audio: false, video: { facingMode: { exact: targetFacing }, width: { ideal: idealW }, height: { ideal: idealH } } });
            attempts.push({ audio: false, video: { facingMode: { ideal: targetFacing }, width: { ideal: idealW }, height: { ideal: idealH } } });
            attempts.push({ audio: false, video: { facingMode: targetFacing } });
            attempts.push({ audio: false, video: true });

            function tryAttempt(index) {
                if (index >= attempts.length) {
                    window.closeCameraModal();
                    triggerNativeFallback(targetFacing);
                    return;
                }
                getLegacyUserMedia(attempts[index]).then(function(stream) {
                    currentStream = stream;
                    if ('srcObject' in video) {
                        video.srcObject = stream;
                    } else {
                        video.src = window.URL.createObjectURL(stream);
                    }
                    video.muted = true;
                    var playPromise = video.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch(function() {});
                    }

                    if (navigator.mediaDevices && typeof navigator.mediaDevices.enumerateDevices === 'function') {
                        navigator.mediaDevices.enumerateDevices().then(function(devices) {
                            availableVideoDevices = devices.filter(function(d) { return d.kind === 'videoinput'; });
                        }).catch(function() {});
                    }

                    var track = stream.getVideoTracks ? stream.getVideoTracks()[0] : null;
                    var settings = (track && typeof track.getSettings === 'function') ? track.getSettings() : {};
                    var label = (track && track.label) ? track.label.toLowerCase() : '';
                    var isBack = settings.facingMode
                        ? settings.facingMode !== 'user'
                        : (label.indexOf('front') === -1 && label.indexOf('user') === -1 && label.indexOf('selfie') === -1 && currentFacingMode === 'environment');

                    var badge = document.getElementById('camera-facing-badge');
                    if (badge) {
                        badge.textContent = isBack ? '● KAMERA BELAKANG' : '● KAMERA DEPAN';
                        badge.className = 'text-[9px] font-mono bg-black/75 ' + (isBack ? 'text-emerald-400 border-emerald-400/40' : 'text-sky-400 border-sky-400/40') + ' px-2.5 py-1 rounded-full border font-bold';
                    }
                    var nextLabel = isBack ? 'Depan' : 'Belakang';
                    var flipLabel = document.getElementById('flip-label');
                    var flipTopLabel = document.getElementById('flip-top-label');
                    if (flipLabel) flipLabel.textContent = nextLabel;
                    if (flipTopLabel) flipTopLabel.textContent = nextLabel;
                }).catch(function() {
                    tryAttempt(index + 1);
                });
            }

            tryAttempt(0);
        }

        function stopCameraStream() {
            if (currentStream) {
                var tracks = currentStream.getTracks ? currentStream.getTracks() : [];
                for (var i = 0; i < tracks.length; i++) {
                    tracks[i].stop();
                }
                currentStream = null;
            }
            var video = document.getElementById('camera-video');
            if (video) video.srcObject = null;
        }

        window.flipCamera = function() {
            currentFacingMode = (currentFacingMode === 'environment') ? 'user' : 'environment';
            startCameraStream();
        };

        window.capturePhoto = function() {
            if (isCapturingPhoto) return;

            var video = document.getElementById('camera-video');
            var canvas = document.getElementById('camera-canvas');
            var flash = document.getElementById('camera-flash');
            var loading = document.getElementById('camera-uploading');

            if (!video || !video.videoWidth || !video.videoHeight) {
                alert('Kamera sedang memuat gambar, tunggu 1 detik lalu tekan kembali.');
                return;
            }

            isCapturingPhoto = true;

            if (flash) {
                flash.classList.remove('opacity-0');
                flash.classList.add('opacity-100');
                setTimeout(function() {
                    flash.classList.remove('opacity-100');
                    flash.classList.add('opacity-0');
                }, 120);
            }

            var w = video.videoWidth;
            var h = video.videoHeight;
            var maxDim = isLowEndDevice ? 960 : 1280;
            var jpegQuality = isLowEndDevice ? 0.72 : 0.78;
            if (w > maxDim || h > maxDim) {
                if (w > h) {
                    h = Math.round((h * maxDim) / w);
                    w = maxDim;
                } else {
                    w = Math.round((w * maxDim) / h);
                    h = maxDim;
                }
            }

            canvas.width = w;
            canvas.height = h;
            var ctx = canvas.getContext('2d');
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.drawImage(video, 0, 0, w, h);

            var dataUrl = '';
            try {
                dataUrl = canvas.toDataURL('image/jpeg', jpegQuality);
            } catch (e) {
                dataUrl = '';
            }
            // Bebaskan memori bitmap canvas segera (krusial untuk HP RAM 1-2GB)
            canvas.width = 1;
            canvas.height = 1;

            if (!dataUrl || dataUrl.indexOf('data:image/') !== 0) {
                isCapturingPhoto = false;
                alert('Gagal memproses hasil jepretan kamera. Silakan coba lagi atau gunakan tombol Kamera HP.');
                return;
            }

            var captionText = (currentFacingMode === 'user') ? 'Kamera Depan HP' : 'Kamera Belakang HP';

            if (loading) loading.classList.remove('hidden');

            uploadBase64Photo(dataUrl, captionText, function(ok) {
                isCapturingPhoto = false;
                if (loading) loading.classList.add('hidden');
                if (ok) window.closeCameraModal();
            });
        };

        function uploadBase64Photo(dataUrl, captionText, done) {
            fetch(CAMERA_UPLOAD_URL, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CAMERA_CSRF,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    team_id: CAMERA_TEAM_ID,
                    image_base64: dataUrl,
                    caption: captionText || 'Dokumentasi Lapangan'
                })
            })
            .then(parseCameraJsonResponse)
            .then(function(data) {
                if (data && data.success) {
                    appendPhotoCard(data.photo);
                    if (done) done(true);
                } else {
                    alert('Gagal mengunggah foto: ' + ((data && data.message) || 'Terjadi kesalahan.'));
                    if (done) done(false);
                }
            })
            .catch(function(err) {
                alert('Gagal menyimpan foto: ' + ((err && err.message) || 'Koneksi terputus. Silakan coba lagi.'));
                if (done) done(false);
            });
        }

        function uploadRawFile(file, captionText, done) {
            var formData = new FormData();
            formData.append('team_id', CAMERA_TEAM_ID);
            formData.append('photo_file', file);
            formData.append('caption', captionText || 'Dokumentasi HP');

            fetch(CAMERA_UPLOAD_URL, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': CAMERA_CSRF,
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(parseCameraJsonResponse)
            .then(function(data) {
                if (data && data.success) {
                    appendPhotoCard(data.photo);
                    if (done) done(true);
                } else {
                    alert('Gagal upload foto: ' + ((data && data.message) || 'Ukuran file terlalu besar atau format tidak didukung.'));
                    if (done) done(false);
                }
            })
            .catch(function(err) {
                alert('Gagal mengunggah foto: ' + ((err && err.message) || 'Koneksi terputus.'));
                if (done) done(false);
            });
        }

        function compressAndUploadFile(file, captionText, done) {
            if (!document.createElement('canvas').getContext) {
                uploadRawFile(file, captionText, done);
                return;
            }

            function processImageSource(srcUrl, revokeAfter) {
                var img = new Image();
                img.onload = function() {
                    try {
                        var w = img.width;
                        var h = img.height;
                        var maxDim = isLowEndDevice ? 960 : 1280;
                        var jpegQuality = isLowEndDevice ? 0.72 : 0.78;
                        if (w > maxDim || h > maxDim) {
                            if (w > h) {
                                h = Math.round((h * maxDim) / w);
                                w = maxDim;
                            } else {
                                w = Math.round((w * maxDim) / h);
                                h = maxDim;
                            }
                        }
                        var canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        var ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, w, h);
                        var compressedDataUrl = canvas.toDataURL('image/jpeg', jpegQuality);
                        canvas.width = 1;
                        canvas.height = 1;
                        if (revokeAfter && window.URL && typeof window.URL.revokeObjectURL === 'function') {
                            window.URL.revokeObjectURL(srcUrl);
                        }
                        if (!compressedDataUrl || compressedDataUrl.indexOf('data:image/') !== 0) {
                            uploadRawFile(file, captionText, done);
                            return;
                        }
                        uploadBase64Photo(compressedDataUrl, captionText, done);
                    } catch (e) {
                        if (revokeAfter && window.URL && typeof window.URL.revokeObjectURL === 'function') {
                            window.URL.revokeObjectURL(srcUrl);
                        }
                        uploadRawFile(file, captionText, done);
                    }
                };
                img.onerror = function() {
                    if (revokeAfter && window.URL && typeof window.URL.revokeObjectURL === 'function') {
                        window.URL.revokeObjectURL(srcUrl);
                    }
                    uploadRawFile(file, captionText, done);
                };
                img.src = srcUrl;
            }

            // Prioritaskan URL.createObjectURL (hemat RAM pada HP kentang dibanding FileReader base64)
            if (window.URL && typeof window.URL.createObjectURL === 'function') {
                try {
                    var objectUrl = window.URL.createObjectURL(file);
                    processImageSource(objectUrl, true);
                    return;
                } catch (e) {}
            }

            if (!window.FileReader) {
                uploadRawFile(file, captionText, done);
                return;
            }

            var reader = new FileReader();
            reader.onload = function(ev) {
                processImageSource(ev.target.result, false);
            };
            reader.onerror = function() {
                uploadRawFile(file, captionText, done);
            };
            reader.readAsDataURL(file);
        }

        window.handleNativeFileUpload = function(inputEl, captionText) {
            var files = inputEl && inputEl.files ? Array.prototype.slice.call(inputEl.files) : [];
            if (!files.length) return;
            if (!CAMERA_TEAM_ID) {
                alert('Pilih regu terlebih dahulu sebelum mengunggah foto.');
                inputEl.value = '';
                return;
            }

            var idx = 0;
            function nextFile() {
                if (idx >= files.length) {
                    setInlineStatus(false);
                    inputEl.value = '';
                    return;
                }
                setInlineStatus(true, 'Mengompresi & menyimpan foto ' + (idx + 1) + ' dari ' + files.length + '...');
                compressAndUploadFile(files[idx], captionText, function() {
                    idx++;
                    nextFile();
                });
            }
            nextFile();
        };

        window.handleGalleryUpload = function(inputEl) {
            window.handleNativeFileUpload(inputEl, 'Dokumentasi Galeri');
        };

        function appendPhotoCard(photo) {
            var grid = document.getElementById('photos-grid');
            if (!grid || !photo) return;
            var notice = document.getElementById('empty-photos-notice');
            if (notice) notice.remove();

            var count = grid.querySelectorAll('.group').length + 1;
            var card = document.createElement('div');
            card.id = 'photo-card-' + photo.id;
            card.className = 'relative rounded-xl overflow-hidden border border-slate-700 bg-slate-800 aspect-[4/3] group';
            var imgUrl = photo.photo_url || photo.url || '';
            card.innerHTML = ''
                + '<img src="' + imgUrl + '" alt="Dokumentasi" class="w-full h-full object-cover">'
                + '<div class="absolute inset-0 bg-gradient-to-t from-black/85 via-transparent to-transparent flex flex-col justify-between p-1.5">'
                + '  <div class="flex items-center justify-between">'
                + '    <span class="text-[8px] font-mono bg-black/70 text-emerald-400 px-1 py-0.5 rounded font-bold">Foto ' + count + '</span>'
                + '    <button type="button" onclick="deletePhoto(' + photo.id + ')" class="w-5 h-5 bg-red-600 text-white rounded-full flex items-center justify-center text-[9px] font-bold">✕</button>'
                + '  </div>'
                + '  <div class="text-[8px] font-bold text-white truncate">' + (photo.caption || 'Dokumentasi') + '</div>'
                + '</div>';
            grid.appendChild(card);

            var countText = document.getElementById('photo-count-text');
            if (countText) countText.textContent = count + ' Foto Terlampir';
        }

        window.deletePhoto = function(photoId) {
            if (!confirm('Hapus foto dokumentasi ini?')) return;

            fetch(CAMERA_DELETE_BASE + '/' + photoId, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': CAMERA_CSRF,
                    'Accept': 'application/json'
                }
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data && data.success) {
                    var el = document.getElementById('photo-card-' + photoId);
                    if (el) el.remove();

                    var grid = document.getElementById('photos-grid');
                    var remaining = grid ? grid.querySelectorAll('.group').length : 0;
                    var countText = document.getElementById('photo-count-text');
                    if (countText) countText.textContent = remaining + ' Foto Terlampir';

                    if (grid && remaining === 0) {
                        grid.innerHTML = '<div id="empty-photos-notice" class="col-span-2 text-center py-2 bg-slate-950/60 border border-dashed border-slate-800 rounded-xl text-slate-500 text-[10px]">Belum ada foto. Tekan <strong>"Buka Kamera"</strong> atau <strong>"Kamera Belakang / Depan (HP)"</strong> untuk lampiran bukti fisik.</div>';
                    }
                } else {
                    alert('Gagal menghapus foto: ' + ((data && data.message) || 'Terjadi kesalahan.'));
                }
            });
        };
    })();
</script>
