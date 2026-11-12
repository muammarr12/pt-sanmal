const MAX_ACCEPTABLE_ACCURACY_METERS = 100;
const MAX_READING_AGE_MS = 15_000;
const LOCATION_RETRY_ATTEMPTS = 3;
const LOCATION_ATTEMPT_TIMEOUT_MS = 5_000;

/**
 * Mengelola GPS dan reverse geocoding di luar komponen UI kamera.
 * Tidak memeriksa jarak dari kantor; hanya kualitas dan kesegaran pembacaan.
 */
export default class LocationTracker {
    constructor({ onChange, onError, reverseGeocodeUrl } = {}) {
        this.onChange = onChange;
        this.onError = onError;
        this.reverseGeocodeUrl = reverseGeocodeUrl;
        this.watchId = null;
        this.freshnessTimer = null;
        this.best = null;
        this.liveAccuracy = null;
        this.address = '';
        this.addressLoading = false;
        this.lastGeocodedAt = 0;
        this.lastGeocodedPosition = null;
        this.addressRequestId = 0;
        this.pendingGeocodePosition = null;
        this.addressRequestPromise = null;
        this.locationSnapshot = null;
        this.locationStatus = 'searching';
        this.locationError = null;
        this.snapshotRequestId = 0;
        this.waiters = [];
        this.snapshotWaiters = [];
        this.gpsReady = false;
        this.gpsStatusText = 'Memeriksa izin dan layanan lokasi…';
        this.accessGranted = false;
        this.accessError = null;
        this.permissionStatus = null;
        this.permissionChangeHandler = null;
        this.sessionId = 0;
        this.candidateRequestId = 0;
        this.latestCandidateMeasuredAt = 0;
    }

    snapshot() {
        return {
            best: this.best,
            liveAccuracy: this.liveAccuracy,
            address: this.locationSnapshot?.address || '',
            addressLoading: this.addressLoading,
            locationSnapshot: this.locationSnapshot,
            locationStatus: this.locationStatus,
            locationError: this.locationError,
            gpsReady: this.gpsReady,
            gpsStatusText: this.gpsStatusText,
            accessGranted: this.accessGranted,
            accessError: this.accessError,
        };
    }

    publish() {
        this.updateStatus();
        this.onChange?.(this.snapshot());
    }

    updateStatus() {
        const age = this.best ? Date.now() - (this.best.measuredAt ?? this.best.receivedAt) : Infinity;
        const fresh = age >= 0 && age <= MAX_READING_AGE_MS;
        this.gpsReady = Boolean(
            this.best && fresh && Number.isFinite(this.best.accuracy)
            && this.best.accuracy >= 0 && this.best.accuracy <= MAX_ACCEPTABLE_ACCURACY_METERS
        );

        if (!this.best || !fresh) {
            this.gpsStatusText = 'Mencari lokasi GPS presisi…';
        } else if (this.best.accuracy > MAX_ACCEPTABLE_ACCURACY_METERS) {
            this.gpsStatusText = 'Akurasi GPS ±' + Math.round(this.best.accuracy) + ' m — menunggu lokasi lebih presisi';
        } else {
            this.gpsStatusText = 'GPS siap · akurasi ±' + Math.round(this.best.accuracy) + ' m';
        }
    }

    toPlain(position) {
        return {
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            accuracy: position.coords.accuracy,
            measuredAt: Number.isFinite(position.timestamp) ? position.timestamp : Date.now(),
            receivedAt: Date.now(),
        };
    }

    async prepareAccess(timeoutMs = 5000) {
        const sessionId = this.sessionId;
        if (!navigator.geolocation) {
            this.accessGranted = false;
            this.accessError = 'no-geolocation';
            this.publish();
            throw new Error(this.accessError);
        }

        // Permissions API lets us distinguish an approved permission from a
        // still-pending prompt. Geolocation timeout is acceptable only after
        // the browser explicitly reports that permission is granted.
        try {
            if (navigator.permissions?.query) {
                this.permissionStatus = await navigator.permissions.query({ name: 'geolocation' });
                if (this.permissionStatus.state === 'denied') {
                    this.accessGranted = false;
                    this.accessError = 'permission-denied';
                    this.publish();
                    throw new Error(this.accessError);
                }

                this.permissionChangeHandler = () => {
                    if (sessionId !== this.sessionId) return;
                    if (this.permissionStatus?.state !== 'granted') {
                        this.accessGranted = false;
                        this.accessError = 'permission-denied';
                    } else {
                        this.accessError = null;
                    }
                    this.publish();
                };
                this.permissionStatus.addEventListener?.('change', this.permissionChangeHandler);
            }
        } catch (error) {
            if (error.message === 'permission-denied') throw error;
            // Some browsers expose geolocation but do not implement this
            // Permissions API descriptor. A successful location fix below
            // remains the fallback proof of access.
            this.permissionStatus = null;
        }

        if (sessionId !== this.sessionId) return false;

        return new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    if (sessionId !== this.sessionId) {
                        resolve(false);
                        return;
                    }
                    this.accessGranted = true;
                    this.accessError = null;
                    this.handlePosition(this.toPlain(position));
                    this.publish();
                    resolve(true);
                },
                (error) => {
                    if (sessionId !== this.sessionId) {
                        resolve(false);
                        return;
                    }
                    if (error.code === 1) {
                        this.accessGranted = false;
                        this.accessError = 'permission-denied';
                    } else if (error.code === 2) {
                        this.accessGranted = false;
                        this.accessError = 'location-unavailable';
                    } else if (error.code === 3 && this.permissionStatus?.state === 'granted') {
                        // The browser confirms permission and the location
                        // service did not report itself unavailable. A fix may
                        // still arrive asynchronously through watchPosition.
                        this.accessGranted = true;
                        this.accessError = null;
                        this.publish();
                        resolve(true);
                        return;
                    } else {
                        this.accessGranted = false;
                        this.accessError = 'permission-unconfirmed';
                    }

                    this.publish();
                    reject(new Error(this.accessError));
                },
                { enableHighAccuracy: true, timeout: timeoutMs, maximumAge: 0 },
            );
        });
    }

    start() {
        if (this.watchId !== null) {
            this.publish();
            return;
        }

        if (!navigator.geolocation) {
            this.accessGranted = false;
            this.accessError = 'no-geolocation';
            this.gpsStatusText = 'Browser tidak mendukung GPS';
            this.publish();
            this.onError?.('Browser tidak mendukung pengambilan lokasi.');
            return;
        }

        const sessionId = ++this.sessionId;
        this.watchId = navigator.geolocation.watchPosition(
            (position) => {
                if (sessionId === this.sessionId) this.handlePosition(this.toPlain(position));
            },
            (error) => {
                if (sessionId !== this.sessionId) return;
                if (error.code === 1) {
                    this.accessGranted = false;
                    this.accessError = 'permission-denied';
                    this.onError?.('Izin lokasi ditolak. Aktifkan izin lokasi di pengaturan browser.');
                } else if (error.code === 2) {
                    this.accessGranted = false;
                    this.accessError = 'location-unavailable';
                    this.gpsStatusText = 'Layanan lokasi tidak tersedia atau dinonaktifkan';
                } else if (error.code === 3) {
                    this.gpsStatusText = 'GPS masih mencari lokasi presisi…';
                }
                this.publish();
            },
            { enableHighAccuracy: true, timeout: 25_000, maximumAge: 0 },
        );

        this.freshnessTimer = window.setInterval(() => this.publish(), 1000);
        this.publish();
    }

    handlePosition(reading) {
        const previous = this.best;
        const previousFresh = previous && Date.now() - previous.receivedAt <= MAX_READING_AGE_MS;
        const validAccuracy = Number.isFinite(reading.accuracy)
            && reading.accuracy >= 0
            && reading.accuracy <= MAX_ACCEPTABLE_ACCURACY_METERS;

        // Utamakan pembacaan terbaru yang memenuhi kualitas. Jika belum ada,
        // pertahankan pembacaan terbaik yang masih segar sambil terus mencari.
        if (!previous || !previousFresh || validAccuracy || reading.accuracy < previous.accuracy) {
            this.best = reading;
            this.liveAccuracy = Math.round(reading.accuracy);
        }

        if (validAccuracy) {
            const waiters = [...this.waiters];
            this.waiters = [];
            waiters.forEach((waiter) => {
                window.clearTimeout(waiter.timer);
                waiter.resolve(reading);
            });
        }

        // Geocoding berjalan di belakang layar. Snapshot hanya dipromosikan
        // setelah alamat untuk pembacaan yang sama berhasil diperoleh.
        this.publish();
        // Do not cancel an in-flight reverse-geocoding request for every GPS
        // jitter. Let it finish, then subsequent watch readings can be tried
        // if no usable address was returned.
        if (validAccuracy && !this.addressLoading) this.resolveCandidate(reading);
    }

    async resolveCandidate(position) {
        const sessionId = this.sessionId;
        const measuredAt = position.measuredAt ?? position.receivedAt;
        if (measuredAt < this.latestCandidateMeasuredAt) return null;
        this.latestCandidateMeasuredAt = measuredAt;
        const requestId = ++this.candidateRequestId;
        const candidate = Object.freeze({ ...position });
        this.locationStatus = 'geocoding';
        this.locationError = null;
        this.publish();

        const address = await this.resolveAddress(candidate);
        if (sessionId !== this.sessionId || requestId !== this.candidateRequestId) return null;
        if (!address || !this.samePosition(this.lastGeocodedPosition, candidate)) {
            if (!this.locationSnapshot) {
                this.locationStatus = 'failed';
                this.locationError = 'address-not-found';
            } else {
                this.locationStatus = 'ready';
            }
            this.publish();
            return null;
        }

        // Coordinates, accuracy, timestamps, and address are promoted as
        // one immutable unit; no partial candidate can replace a good one.
        this.locationSnapshot = Object.freeze({
            ...candidate,
            address,
        });
        this.locationStatus = 'ready';
        this.locationError = null;
        this.publish();
        this.resolveSnapshotWaiters(this.locationSnapshot);

        return this.locationSnapshot;
    }

    prepareSnapshot(timeoutMs = 20_000) {
        if (this.locationSnapshot) return Promise.resolve(this.locationSnapshot);
        if (this.watchId === null) this.start();

        return new Promise((resolve, reject) => {
            const waiter = {
                resolve: (snapshot) => {
                    window.clearTimeout(waiter.timer);
                    this.snapshotWaiters = this.snapshotWaiters.filter((item) => item !== waiter);
                    resolve(snapshot);
                },
                reject: (error) => {
                    window.clearTimeout(waiter.timer);
                    this.snapshotWaiters = this.snapshotWaiters.filter((item) => item !== waiter);
                    reject(error);
                },
                timer: window.setTimeout(() => {
                    waiter.reject(new Error('location-snapshot-timeout'));
                }, timeoutMs),
            };

            this.snapshotWaiters.push(waiter);

            // A snapshot may have been promoted between the initial check
            // and waiter registration.
            if (this.locationSnapshot) waiter.resolve(this.locationSnapshot);
        });
    }

    resolveSnapshotWaiters(snapshot) {
        const waiters = [...this.snapshotWaiters];
        this.snapshotWaiters = [];
        waiters.forEach((waiter) => waiter.resolve(snapshot));
    }

    samePosition(a, b) {
        if (!a || !b) return false;

        return Number(a.latitude).toFixed(5) === Number(b.latitude).toFixed(5)
            && Number(a.longitude).toFixed(5) === Number(b.longitude).toFixed(5);
    }

    getAddressForPosition(position) {
        return this.samePosition(this.lastGeocodedPosition, position) ? this.address : '';
    }

    async resolveAddress(position, force = false) {
        if (!position) return '';

        const addressMatchesPosition = this.samePosition(this.lastGeocodedPosition, position);
        if (!force && addressMatchesPosition && this.address && Date.now() - this.lastGeocodedAt < 300_000) {
            return this.address;
        }

        // Hindari request duplikat untuk koordinat yang sama. Pemanggil
        // menserialisasi geocoding kandidat agar noise GPS tidak membatalkan request.
        if (this.addressRequestPromise && this.samePosition(this.pendingGeocodePosition, position)) {
            return this.addressRequestPromise;
        }

        const requestId = ++this.addressRequestId;
        const positionSnapshot = { ...position };
        this.pendingGeocodePosition = positionSnapshot;
        // Keep the last successful address/cache while a newer candidate is
        // resolving. A failed request must not erase an accepted snapshot.
        this.addressLoading = true;
        this.publish();

        this.addressRequestPromise = (async () => {
            try {
                if (!this.reverseGeocodeUrl) throw new Error('reverse-geocode-url-missing');

                const url = new URL(this.reverseGeocodeUrl, window.location.origin);
                url.search = new URLSearchParams({
                    latitude: String(positionSnapshot.latitude),
                    longitude: String(positionSnapshot.longitude),
                }).toString();

                const response = await fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: AbortSignal.timeout ? AbortSignal.timeout(8000) : undefined,
                });
                if (!response.ok) throw new Error('reverse-geocode-failed');

                const result = await response.json();
                // Respons hanya boleh mengubah state jika masih request terbaru.
                if (requestId !== this.addressRequestId) return '';

                this.address = typeof result.address === 'string'
                    ? result.address.slice(0, 500)
                    : '';
                this.lastGeocodedAt = Date.now();
                this.lastGeocodedPosition = positionSnapshot;
                return this.address;
            } catch (error) {
                if (requestId === this.addressRequestId) {
                    console.warn('Reverse geocoding tidak tersedia:', error);
                }
                return '';
            } finally {
                if (requestId === this.addressRequestId) {
                    this.addressLoading = false;
                    this.pendingGeocodePosition = null;
                    this.addressRequestPromise = null;
                    this.publish();
                }
            }
        })();

        return this.addressRequestPromise;
    }

    async getFreshPosition() {
        if (!navigator.geolocation) throw new Error('no-geolocation');

        const age = this.best ? Date.now() - (this.best.measuredAt ?? this.best.receivedAt) : Infinity;
        if (this.best && age >= 0 && age <= MAX_READING_AGE_MS
            && this.best.accuracy <= MAX_ACCEPTABLE_ACCURACY_METERS) {
            return this.best;
        }

        if (this.watchId === null) this.start();

        for (let attempt = 1; attempt <= LOCATION_RETRY_ATTEMPTS; attempt += 1) {
            try {
                return await this.waitForAccuratePosition(LOCATION_ATTEMPT_TIMEOUT_MS);
            } catch (error) {
                if (attempt === LOCATION_RETRY_ATTEMPTS) {
                    this.gpsStatusText = 'GPS tidak tersedia atau belum cukup presisi.';
                    this.publish();
                    throw error;
                }
            }
        }

        throw new Error('location-not-accurate');
    }

    waitForAccuratePosition(timeoutMs) {
        return new Promise((resolve, reject) => {
            const waiter = {
                resolve,
                reject,
                timer: window.setTimeout(() => {
                    this.waiters = this.waiters.filter((item) => item !== waiter);
                    reject(new Error('location-not-accurate'));
                }, timeoutMs),
            };
            this.waiters.push(waiter);
        });
    }

    async remeasure() {
        this.onError?.(null);
        try {
            const position = await this.getFreshPosition();
            await this.resolveAddress(position);
            return position;
        } catch (error) {
            this.onError?.(
                error.message === 'location-not-accurate'
                    ? 'Akurasi GPS belum memadai setelah menunggu. Pindah ke area terbuka lalu coba refresh lokasi.'
                    : 'Lokasi belum dapat diperoleh. Periksa izin lokasi dan coba lagi.'
            );
            throw error;
        }
    }

    stop() {
        this.sessionId += 1;
        this.candidateRequestId += 1;
        this.latestCandidateMeasuredAt = 0;
        this.snapshotRequestId += 1;
        this.locationSnapshot = null;
        this.locationStatus = 'searching';
        this.locationError = null;
        this.best = null;
        this.liveAccuracy = null;
        this.gpsReady = false;
        this.gpsStatusText = 'Mencari lokasi GPS presisi…';
        this.addressRequestId += 1;
        this.address = '';
        this.lastGeocodedPosition = null;
        this.pendingGeocodePosition = null;
        this.addressRequestPromise = null;
        this.addressLoading = false;
        if (this.watchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(this.watchId);
        }
        this.watchId = null;

        this.permissionStatus?.removeEventListener?.('change', this.permissionChangeHandler);
        this.permissionStatus = null;
        this.permissionChangeHandler = null;
        this.accessGranted = false;

        if (this.freshnessTimer !== null) {
            window.clearInterval(this.freshnessTimer);
            this.freshnessTimer = null;
        }

        const waiters = [...this.waiters];
        this.waiters = [];
        waiters.forEach((waiter) => {
            window.clearTimeout(waiter.timer);
            waiter.reject(new Error('location-stopped'));
        });

        const snapshotWaiters = [...this.snapshotWaiters];
        this.snapshotWaiters = [];
        snapshotWaiters.forEach((waiter) => waiter.reject(new Error('location-stopped')));

        this.publish();
    }
}
