import LocationTracker from './location-tracker.js';
import { createAttendancePhoto, drawAttendanceWatermark, loadAttendanceWatermarkLogo } from './attendance-photo.js';
/**
 * Kamera absensi berbasis Alpine.
 *
 * Tanggung jawab:
 * - membuka/menutup kamera dan beralih kamera depan/belakang bila tersedia;
 * - mengambil GPS dan reverse geocoding alamat;
 * - mengirim frame kamera ke pemroses foto dan mengunggah hasilnya ke Livewire.
 */
export default function attendanceCamera(config = {}) {
    return {
        stream: null,
        cameraSessionId: 0,
        activeVideoTrack: null,
        trackEndedHandler: null,
        visibilityHandler: null,
        pageHideHandler: null,
        active: false,
        starting: false,
        busy: false,
        fallback: false,
        error: null,
        name: config.name || 'Pegawai SanMal',
        eventLabel: config.eventLabel || 'Absensi',
        timezone: 'Asia/Makassar',
        timezoneChangeHandler: null,
        facingMode: 'user',
        cameraInputs: [],
        canSwitchCamera: false,
        activeDeviceId: null,
        videoReady: false,
        isLandscape: window.matchMedia('(orientation: landscape)').matches,
        orientationQuery: null,
        orientationHandler: null,
        isSmallScreen: window.matchMedia('(max-width: 640px)').matches,
        smallScreenQuery: null,
        smallScreenHandler: null,
        watermarkRenderId: 0,

        locationTracker: null,
        best: null,
        liveAccuracy: null,
        gpsReady: false,
        locationAccessReady: false,
        gpsStatusText: 'Memeriksa izin dan layanan lokasi…',
        address: '',
        addressLoading: false,
        locationSnapshot: null,
        locationSnapshotReady: false,
        locationSnapshotFailed: false,
        locationStartupTimedOut: false,
        locationStatusMessage: 'Sedang mencari lokasi...',

        capturedBlob: null,
        capturedUrl: null,
        capturedPosition: null,
        capturedAddress: '',
        capturedAt: null,

        get viewportStyle() {
            const isSmallScreen = this.isSmallScreen;

            // HP memakai seluruh layar. Laptop memakai maksimal 80% layar.
            // Rasio viewport hanya mengatur tampilan; foto final memakai rasio asli kamera.
            if (isSmallScreen) {
                return this.isLandscape
                    ? 'width:100vw; height:100dvh; max-width:100vw; max-height:100dvh; aspect-ratio:16 / 9;'
                    : 'width:100vw; height:100dvh; max-width:100vw; max-height:100dvh; aspect-ratio:9 / 16;';
            }

            return this.isLandscape
                ? 'width:min(80vw, 142.222dvh); max-width:80vw; max-height:80dvh; aspect-ratio:16 / 9;'
                : 'width:min(45dvh, 80vw); max-width:80vw; max-height:80dvh; aspect-ratio:9 / 16;';
        },

        init() {
            this.name = this.$el?.dataset?.attendanceName || this.name;
            this.eventLabel = this.$el?.dataset?.attendanceEvent || this.eventLabel;
            this.timezone = this.$el?.dataset?.attendanceTimezone || this.timezone;
            this.timezoneChangeHandler = (event) => {
                const timezone = event.detail?.timezone;
                if (!timezone) return;

                this.timezone = timezone;
                if (event.detail?.retake === true) this.clearCapturedPhoto();
                this.updateWatermarkPreview(this.getWatermarkSnapshot());
            };
            window.addEventListener('attendance-timezone-changed', this.timezoneChangeHandler);
            this.orientationQuery = window.matchMedia('(orientation: landscape)');
            this.orientationHandler = (event) => {
                this.isLandscape = event.matches;
            };
            this.orientationQuery.addEventListener?.('change', this.orientationHandler);
            this.smallScreenQuery = window.matchMedia('(max-width: 640px)');
            this.smallScreenHandler = (event) => {
                this.isSmallScreen = event.matches;
            };
            this.smallScreenQuery.addEventListener?.('change', this.smallScreenHandler);
            this.visibilityHandler = () => {
                if (!document.hidden || (!this.active && !this.starting)) return;

                this.stopCameraStream();
                this.error = 'Kamera dihentikan karena halaman tidak aktif. Buka kamera kembali sebelum mengambil foto.';
                this.fallback = true;
            };
            this.pageHideHandler = () => this.stopCameraStream();
            document.addEventListener('visibilitychange', this.visibilityHandler);
            window.addEventListener('pagehide', this.pageHideHandler);

            this.locationTracker = new LocationTracker({
                reverseGeocodeUrl: this.$el?.dataset?.reverseGeocodeUrl,
                onChange: (state) => {
                    // Ignore delayed tracker callbacks after this camera
                    // session has terminated.
                    if (!this.active && !this.starting) return;
                    this.best = state.best;
                    this.liveAccuracy = state.liveAccuracy;
                    this.address = state.address;
                    this.addressLoading = state.addressLoading;
                    // Never let a transient tracker state erase the last
                    // successfully resolved snapshot for this camera session.
                    if (state.locationSnapshot?.address) {
                        this.locationSnapshot = state.locationSnapshot;
                        this.locationStartupTimedOut = false;
                    }
                    this.locationSnapshotReady = Boolean(this.locationSnapshot?.address);
                    this.locationSnapshotFailed = state.locationStatus === 'failed' && !this.locationSnapshot?.address;
                    this.locationStatusMessage = state.locationStatus === 'geocoding'
                        ? 'Sedang menyiapkan alamat lokasi...'
                        : state.locationStatus === 'failed'
                            ? this.locationSnapshot?.address
                                ? 'Lokasi sebelumnya tetap digunakan.'
                                : 'Alamat tidak ditemukan · GPS masih dicari...'
                            : this.locationSnapshot?.address
                                ? 'Lokasi berhasil ditemukan.'
                                : this.locationStartupTimedOut
                                    ? 'Alamat tidak tersedia · GPS masih dicari...'
                                    : 'Sedang mencari lokasi presisi...';
                    this.gpsReady = state.gpsReady;
                    this.locationAccessReady = state.accessGranted;
                    this.gpsStatusText = state.gpsStatusText;
                    this.updateWatermarkPreview();
                },
                onError: (message) => {
                    if (message) this.gpsStatusText = message;
                },
            });
        },

        startLocationWatch() {
            this.locationTracker?.start();
            this.prepareLocationSnapshot();
        },

        async prepareLocationSnapshot(timeoutMs = 20_000) {
            this.locationSnapshotReady = false;
            this.locationSnapshotFailed = false;
            try {
                const snapshot = await this.locationTracker.prepareSnapshot(timeoutMs);
                if (!snapshot || !Number.isFinite(snapshot.latitude) || !Number.isFinite(snapshot.longitude) || !snapshot.address) {
                    throw new Error('location-snapshot-incomplete');
                }

                this.locationSnapshot = snapshot;
                this.locationSnapshotReady = true;
                this.locationSnapshotFailed = false;
                this.locationStartupTimedOut = false;
                return snapshot;
            } catch (error) {
                // A timeout is not a camera error. LocationTracker keeps
                // watching and can still promote a complete snapshot later.
                this.locationSnapshotFailed = true;
                this.locationStartupTimedOut = error.message === 'location-snapshot-timeout';
                if (this.locationStartupTimedOut) {
                    this.locationStatusMessage = 'Alamat tidak tersedia · GPS masih dicari...';
                }
                throw error;
            }
        },

        stopLocationWatch() {
            this.locationTracker?.stop();
        },

        async remeasureLocation() {
            this.error = null;
            try {
                const position = await this.locationTracker.remeasure();
                this.best = position;
                this.liveAccuracy = Math.round(position.accuracy);
            } catch (error) {
                // LocationTracker already supplies a user-facing error message.
            }
        },

        getPosition() {
            if (!this.locationTracker) return Promise.reject(new Error('no-geolocation'));
            return this.locationTracker.getFreshPosition();
        },

        getWatermarkSnapshot(timestamp = new Date(), position = this.locationSnapshot || this.best) {
            // The watermark must describe the exact position object that
            // capture will persist; never look up an unrelated mutable address.
            const address = position?.address || 'Alamat tidak ditemukan';

            return Object.freeze({
                name: this.name,
                eventLabel: this.eventLabel,
                timezone: this.timezone,
                timestamp,
                address,
            });
        },

        updateWatermarkPreview(snapshot = this.getWatermarkSnapshot()) {
            const video = this.getVideoElement();
            const canvas = this.$refs?.watermarkPreview;
            if (!video || !canvas || !video.videoWidth || !video.videoHeight) return;

            if (canvas.width !== video.videoWidth || canvas.height !== video.videoHeight) {
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
            }

            const context = canvas.getContext('2d');
            if (!context) return;

            const renderId = ++this.watermarkRenderId;
            context.clearRect(0, 0, canvas.width, canvas.height);

            loadAttendanceWatermarkLogo().then((logo) => {
                if (
                    !this.active
                    || renderId !== this.watermarkRenderId
                    || canvas !== this.$refs?.watermarkPreview
                ) return;

                context.clearRect(0, 0, canvas.width, canvas.height);
                drawAttendanceWatermark(context, canvas.width, canvas.height, snapshot, logo);
            });
        },

        getVideoElement() {
            const video = this.$refs?.video ?? this.$el?.querySelector('video[x-ref="video"]');
            return video instanceof HTMLVideoElement ? video : null;
        },

        async openCamera(deviceId = null, exactFacing = false) {
            const video = deviceId
                ? { deviceId: { exact: deviceId } }
                : { facingMode: { [exactFacing ? 'exact' : 'ideal']: this.facingMode } };

            return navigator.mediaDevices.getUserMedia({ audio: false, video });
        },

        /**
         * Buka kamera berdasarkan facing mode. Jika browser tidak mendukung
         * constraint `exact` (OverconstrainedError / NotFoundError), fallback
         * ke pemilihan deviceId dari label perangkat.
         */
        async openByFacing(facing) {
            try {
                return await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: { facingMode: { exact: facing } },
                });
            } catch (error) {
                if (!['OverconstrainedError', 'NotFoundError'].includes(error.name)) throw error;

                // Fallback: cari device dari label (label tersedia setelah izin diberikan)
                const hint = facing === 'environment'
                    ? /back|rear|belakang|environment/i
                    : /front|depan|user/i;
                const device = this.cameraInputs.find((d) => hint.test(d.label));
                if (!device) throw error;

                return navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: { deviceId: { exact: device.deviceId } },
                });
            }
        },

        /**
         * Pasang stream ke elemen video, bind track, dan tunggu frame pertama.
         */
        async attachStream(stream) {
            const video = this.getVideoElement();
            if (!video) throw new Error('video-element-not-found');

            this.stream = stream;
            this.bindCameraTrack(stream);
            this.updateCameraMetadata(stream);
            video.srcObject = stream;
            await video.play();
            await this.waitForVideoFrame(video);
        },

        async waitForVideoFrame(video, timeoutMs = 10_000) {
            const hasFrame = () => video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA
                && video.videoWidth > 0
                && video.videoHeight > 0;

            if (hasFrame()) {
                this.videoReady = true;
                return;
            }

            this.videoReady = false;

            await new Promise((resolve, reject) => {
                let timeout;

                const cleanup = () => {
                    video.removeEventListener('loadeddata', onFrame);
                    video.removeEventListener('canplay', onFrame);
                    window.clearTimeout(timeout);
                };

                const onFrame = () => {
                    if (!hasFrame()) return;
                    cleanup();
                    this.videoReady = true;
                    resolve();
                };

                video.addEventListener('loadeddata', onFrame);
                video.addEventListener('canplay', onFrame);
                timeout = window.setTimeout(() => {
                    cleanup();
                    reject(new Error('video-frame-timeout'));
                }, timeoutMs);

                onFrame();
            });
        },

        updateCameraMetadata(stream) {
            const settings = stream?.getVideoTracks?.()[0]?.getSettings?.() ?? {};
            this.activeDeviceId = settings.deviceId || null;
            this.facingMode = settings.facingMode || this.facingMode;
        },

        async refreshCameraList() {
            if (!navigator.mediaDevices?.enumerateDevices) {
                this.cameraInputs = [];
                // On mobile devices assume a second camera exists even when
                // enumerateDevices is unavailable; facingMode constraint is
                // the primary switching mechanism anyway.
                this.canSwitchCamera = /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent);
                return;
            }

            const devices = await navigator.mediaDevices.enumerateDevices();
            this.cameraInputs = devices.filter((device) => device.kind === 'videoinput');

            // Some browsers return a single unlabelled videoinput before
            // permission is granted. On mobile, assume a second camera exists
            // so the flip button stays visible; facingMode: exact will handle
            // the actual switch.
            this.canSwitchCamera = this.cameraInputs.length > 1
                || (this.cameraInputs.length >= 1 && /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent));
        },

        setCameraStartupState(starting) {
            if (this.starting === starting) return;

            this.starting = starting;
            window.dispatchEvent(new CustomEvent('attendance-camera-starting', {
                detail: { starting },
            }));
        },

        async start() {
            if (this.starting || this.active) return;

            this.error = null;
            this.fallback = false;
            this.setCameraStartupState(true);
            this.locationAccessReady = false;
            this.locationSnapshot = null;
            this.locationSnapshotReady = false;
            this.locationSnapshotFailed = false;
            this.locationStartupTimedOut = false;
            this.locationStatusMessage = 'Sedang mencari lokasi presisi...';
            this.startingLocation = true;
            const sessionId = ++this.cameraSessionId;

            try {
                if (!navigator.mediaDevices?.getUserMedia) {
                    throw new Error('camera-unavailable');
                }

                // Start GPS watch immediately so coordinate+address can resolve
                // in the background while the camera stream opens.
                try {
                    this.locationTracker.start();
                } catch (error) {
                    this.gpsStatusText = 'Lokasi belum tersedia; kamera tetap dapat digunakan.';
                    console.warn('Pemantauan GPS tidak dapat dimulai:', error);
                }

                // Ask for location permission (non-blocking).
                this.locationTracker.prepareAccess(20_000).catch((error) => {
                    this.gpsStatusText = error.message === 'permission-denied'
                        ? 'Izin lokasi tidak diberikan.'
                        : 'Lokasi belum tersedia; pencarian tetap dilanjutkan.';
                    return false;
                });

                // Open camera and prepare location snapshot IN PARALLEL.
                // The camera should not wait 20 s for GPS — the snapshot is
                // checked again at capture() time and can still arrive later.
                const [stream] = await Promise.all([
                    this.openCamera(),
                    this.prepareLocationSnapshot(20_000).catch(() => null),
                ]);
                if (sessionId !== this.cameraSessionId) {
                    stream.getTracks().forEach((track) => track.stop());
                    return;
                }
                this.locationAccessReady = Boolean(this.locationTracker.accessGranted);

                this.stream = stream;
                this.bindCameraTrack(stream);
                this.updateCameraMetadata(stream);
                this.active = true;
                await this.$nextTick();
                if (sessionId !== this.cameraSessionId) return;

                const video = this.getVideoElement();
                if (!video) throw new Error('video-element-not-found');

                video.muted = true;
                video.playsInline = true;
                video.srcObject = this.stream;
                await video.play();
                if (sessionId !== this.cameraSessionId) return;
                await this.waitForVideoFrame(video);
                if (sessionId !== this.cameraSessionId) return;
                this.updateWatermarkPreview();
                await this.refreshCameraList().catch(() => {});
            } catch (error) {
                console.error('Kamera gagal dibuka:', error);
                this.stop();

                this.locationAccessReady = false;
                if (error.message === 'permission-denied') {
                    this.error = 'Izin lokasi wajib diberikan. Aktifkan izin lokasi untuk situs ini, lalu buka kamera kembali.';
                } else if (error.message === 'location-unavailable') {
                    this.error = 'Layanan lokasi perangkat tidak tersedia atau dinonaktifkan. Aktifkan Lokasi/GPS, lalu coba kembali.';
                } else if (error.message === 'permission-unconfirmed' || error.message === 'no-geolocation') {
                    this.error = 'Status izin atau layanan lokasi tidak dapat diverifikasi oleh browser. Periksa pengaturan lokasi dan coba browser lain.';
                } else if (error.message === 'video-element-not-found') {
                    this.error = 'Elemen video tidak ditemukan. Muat ulang halaman dan coba kembali.';
                } else if (error.message === 'video-frame-timeout') {
                    this.error = 'Kamera terbuka tetapi belum mengirim gambar. Tutup aplikasi kamera lain lalu coba kembali.';
                } else if (error.message === 'camera-unavailable' || error.name === 'SecurityError') {
                    this.error = 'Kamera tidak tersedia. Buka halaman melalui HTTPS atau localhost.';
                } else if (error.name === 'NotAllowedError') {
                    this.error = 'Izin kamera ditolak. Aktifkan izin kamera di pengaturan browser.';
                } else if (error.name === 'NotFoundError') {
                    this.error = 'Kamera tidak ditemukan di perangkat ini.';
                } else if (error.name === 'NotReadableError' || error.name === 'AbortError') {
                    this.error = 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
                } else {
                    this.error = 'Kamera tidak dapat dibuka. Periksa izin dan dukungan browser.';
                }

                this.fallback = true;
            } finally {
                this.setCameraStartupState(false);
            }
        },

        async switchCamera() {
            if (this.busy || this.starting || !this.canSwitchCamera) return;

            const sessionId = this.cameraSessionId;
            const previousFacing = this.facingMode;
            const targetFacing = previousFacing === 'user' ? 'environment' : 'user';

            this.starting = true;
            this.error = null;
            this.videoReady = false;

            // 1. Lepas kamera lama DULU — banyak HP Android (dan sebagian iOS)
            //    hanya mengizinkan satu kamera aktif pada satu waktu.
            this.unbindCameraTrack();
            this.stream?.getTracks().forEach((t) => t.stop());
            this.stream = null;
            const video = this.getVideoElement();
            if (video) video.srcObject = null;

            try {
                const next = await this.openByFacing(targetFacing);
                if (sessionId !== this.cameraSessionId) {
                    next.getTracks().forEach((t) => t.stop());
                    return;
                }

                // Set secara eksplisit — settings.facingMode sering kosong di mobile
                this.facingMode = targetFacing;
                await this.attachStream(next);
                await this.refreshCameraList().catch(() => {});
            } catch (error) {
                console.warn('Pergantian kamera gagal:', error);
                if (sessionId !== this.cameraSessionId) return;

                // 2. Rollback ke kamera sebelumnya
                try {
                    this.facingMode = previousFacing;
                    await this.attachStream(await this.openByFacing(previousFacing));
                    this.error = 'Kamera tidak dapat diganti pada perangkat ini.';
                } catch {
                    this.stopCameraStream();
                    this.fallback = true;
                    this.error = 'Kamera terputus saat berganti. Buka kamera kembali.';
                }
            } finally {
                this.starting = false;
            }
        },

        bindCameraTrack(stream) {
            this.unbindCameraTrack();

            const track = stream?.getVideoTracks?.()[0];
            if (!track) return;

            this.activeVideoTrack = track;
            this.trackEndedHandler = () => {
                if (this.stream !== stream) return;

                this.stopCameraStream();
                this.error = 'Koneksi kamera terputus. Buka kamera kembali sebelum melanjutkan.';
                this.fallback = true;
            };
            track.addEventListener?.('ended', this.trackEndedHandler, { once: true });
        },

        unbindCameraTrack() {
            if (this.activeVideoTrack && this.trackEndedHandler) {
                this.activeVideoTrack.removeEventListener?.('ended', this.trackEndedHandler);
            }

            this.activeVideoTrack = null;
            this.trackEndedHandler = null;
        },

        stopCameraStream() {
            this.cameraSessionId += 1;
            this.unbindCameraTrack();

            const video = this.getVideoElement();
            if (video) {
                video.pause();
                video.srcObject = null;
            }

            this.stream?.getTracks().forEach((track) => track.stop());
            this.stream = null;
            this.activeDeviceId = null;
            this.videoReady = false;
            this.active = false;
            this.setCameraStartupState(false);
            this.stopLocationWatch();
            // This method is the single boundary for every camera-session
            // termination path (close, ended track, page lifecycle, fatal error).
            this.locationSnapshot = null;
            this.locationSnapshotReady = false;
            this.locationSnapshotFailed = false;
            this.locationStartupTimedOut = false;
            this.locationStatusMessage = 'Sedang mencari lokasi...';
        },

        stop() {
            this.stopCameraStream();
            this.locationAccessReady = false;
            this.locationSnapshot = null;
            this.locationSnapshotReady = false;
            this.locationSnapshotFailed = false;
            this.locationStartupTimedOut = false;
            this.locationStatusMessage = 'Sedang mencari lokasi...';
            this.clearCapturedPhoto();
        },

        clearCapturedPhoto() {
            if (this.capturedUrl) URL.revokeObjectURL(this.capturedUrl);
            this.capturedUrl = null;
            this.capturedBlob = null;
            this.capturedAt = null;
            this.capturedPosition = null;
            this.capturedAddress = '';
        },

        async capture() {
            const video = this.getVideoElement();
            if (!video || !this.videoReady || !video.videoWidth || !video.videoHeight || this.busy) return;
            this.error = null;
            this.busy = true;
            this.clearCapturedPhoto();
            try {
                // Prefer the last complete session snapshot. If no address
                // has resolved, retain a currently fresh GPS reading with a
                // null address; otherwise capture without location metadata.
                const latest = this.best;
                const latestAge = latest
                    ? Date.now() - (latest.measuredAt ?? latest.receivedAt)
                    : Infinity;
                const position = this.locationSnapshot || (
                    latest
                    && latestAge >= 0
                    && latestAge <= 15_000
                    && Number.isFinite(latest.accuracy)
                    && latest.accuracy >= 0
                    && latest.accuracy <= 100
                        ? Object.freeze({ ...latest, address: null })
                        : null
                );
                const capturedAt = new Date();
                const watermarkSnapshot = this.getWatermarkSnapshot(capturedAt, position);
                const addressSnapshot = position?.address ?? null;
                this.updateWatermarkPreview(watermarkSnapshot);
                const photo = await createAttendancePhoto({
                    video,
                    facingMode: this.facingMode,
                    watermarkSnapshot,
                });
                this.capturedAt = photo.capturedAt;
                this.capturedPosition = position ? Object.freeze({
                    latitude: position.latitude,
                    longitude: position.longitude,
                    accuracy: position.accuracy,
                    measuredAt: position.measuredAt,
                    receivedAt: position.receivedAt,
                }) : null;
                this.capturedAddress = addressSnapshot;
                this.capturedBlob = photo.blob;
                this.capturedUrl = URL.createObjectURL(photo.blob);
            } catch (error) {
                console.error('Gagal mengambil foto:', error);
                this.error = error.message === 'canvas-context-unavailable'
                    ? 'Foto tidak dapat diproses oleh browser ini.'
                    : error.message === 'photo-size-limit-exceeded'
                        ? 'Ukuran foto tidak dapat diperkecil hingga batas 190 KB. Coba ambil foto kembali.'
                        : 'Foto gagal diproses. Periksa kamera dan coba lagi.';
            } finally {
                this.busy = false;
            }
        },

        retake() {
            this.clearCapturedPhoto();
            this.error = null;
        },

        async useCapturedPhoto() {
            if (!this.capturedBlob || this.busy) return;
            this.busy = true;
            this.error = null;

            try {
                const position = this.capturedPosition;
                this.$wire.latitude = position?.latitude ?? null;
                this.$wire.longitude = position?.longitude ?? null;
                this.$wire.accuracy = position?.accuracy ?? null;
                this.$wire.capturedAt = this.capturedAt;
                this.$wire.addressSnapshot = this.capturedAddress;

                const file = new File([this.capturedBlob], 'attendance-selfie.jpg', {
                    type: 'image/jpeg',
                    lastModified: Date.now(),
                });

                await new Promise((resolve, reject) => {
                    this.$wire.upload('selfie', file, resolve, reject);
                });

                this.stop();
            } catch (error) {
                console.error('Gagal mengunggah foto:', error);
                this.error = 'Foto gagal diunggah. Coba gunakan foto ini kembali.';
            } finally {
                this.busy = false;
            }
        },

        destroy() {
            this.stop();
            this.orientationQuery?.removeEventListener?.('change', this.orientationHandler);
            this.smallScreenQuery?.removeEventListener?.('change', this.smallScreenHandler);
            document.removeEventListener('visibilitychange', this.visibilityHandler);
            window.removeEventListener('pagehide', this.pageHideHandler);
            window.removeEventListener('attendance-timezone-changed', this.timezoneChangeHandler);
        },
    };
}
