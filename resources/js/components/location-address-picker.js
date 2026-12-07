import { convert } from 'geo-coordinates-parser';

const DECIMAL_PAIR = /^\s*(-?\d+(?:\.\d+)?)\s*[,;]\s*(-?\d+(?:\.\d+)?)\s*$/;

export function parseCoordinateInput(value) {
    const input = String(value ?? '').trim();

    if (!input) {
        throw new Error('Masukkan koordinat DMS atau Decimal Degrees.');
    }

    let latitude;
    let longitude;
    const decimalMatch = input.match(DECIMAL_PAIR);

    if (decimalMatch) {
        latitude = Number(decimalMatch[1]);
        longitude = Number(decimalMatch[2]);
    } else {
        const parsed = convert(input, 7);
        latitude = Number(parsed.decimalLatitude);
        longitude = Number(parsed.decimalLongitude);
    }

    if (!Number.isFinite(latitude) || latitude < -90 || latitude > 90) {
        throw new Error('Latitude harus berada di antara -90 dan 90.');
    }

    if (!Number.isFinite(longitude) || longitude < -180 || longitude > 180) {
        throw new Error('Longitude harus berada di antara -180 dan 180.');
    }

    return {
        latitude: latitude.toFixed(7),
        longitude: longitude.toFixed(7),
    };
}

export default function locationAddressPicker(config) {
    return {
        address: config.initialAddress ?? '',
        googleMapsUrl: config.initialGoogleMapsUrl ?? '',
        latitude: config.initialLatitude ?? '',
        longitude: config.initialLongitude ?? '',
        coordinateInput: '',
        resolveUrl: config.resolveUrl,
        reverseUrl: config.reverseUrl,
        candidates: [],
        resolvingUrl: false,
        reverseGeocoding: false,
        copiedLink: false,
        error: '',
        status: '',
        addressRevision: 0,

        previewMapsUrl() {
            const rawUrl = String(this.googleMapsUrl ?? '').trim();

            if (rawUrl && /^https:\/\//i.test(rawUrl)) {
                return rawUrl;
            }

            if (this.hasCoordinates()) {
                const lat = Number(this.latitude).toFixed(6);
                const lng = Number(this.longitude).toFixed(6);

                return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${lat},${lng}`)}`;
            }

            return '';
        },

        async copyPreviewMapsUrl() {
            const url = this.previewMapsUrl();
            if (!url) return;

            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(url);
                } else {
                    const helper = document.createElement('textarea');
                    helper.value = url;
                    helper.setAttribute('readonly', '');
                    helper.style.position = 'fixed';
                    helper.style.opacity = '0';
                    document.body.appendChild(helper);
                    helper.select();
                    document.execCommand('copy');
                    document.body.removeChild(helper);
                }

                this.copiedLink = true;
                setTimeout(() => {
                    this.copiedLink = false;
                }, 2000);
            } catch {
                this.error = 'Gagal menyalin link Maps. Salin langsung dari kolom Google Maps URL.';
            }
        },

        hasCoordinates() {
            if (this.latitude === '' || this.longitude === '') return false;

            const latitude = Number(this.latitude);
            const longitude = Number(this.longitude);

            return Number.isFinite(latitude)
                && Number.isFinite(longitude)
                && latitude >= -90 && latitude <= 90
                && longitude >= -180 && longitude <= 180;
        },

        parseCoordinates() {
            this.error = '';
            this.status = '';

            try {
                const point = parseCoordinateInput(this.coordinateInput);
                this.setCoordinates(point.latitude, point.longitude);
                this.status = 'Koordinat berhasil dikonversi ke Decimal Degrees.';

                if (!String(this.address ?? '').trim() && this.reverseUrl) {
                    this.reverseGeocode();
                }
            } catch (error) {
                this.error = error.message || 'Format koordinat tidak dikenali.';
            }
        },

        setCoordinates(latitude, longitude) {
            this.latitude = Number(latitude).toFixed(7);
            this.longitude = Number(longitude).toFixed(7);
            this.coordinateInput = `${this.latitude}, ${this.longitude}`;
            this.candidates = [];
            this.error = '';
        },

        async resolveGoogleMapsUrl() {
            this.error = '';
            this.status = '';
            this.candidates = [];

            if (!this.googleMapsUrl.trim()) {
                this.error = 'Tempel URL Google Maps terlebih dahulu.';
                return;
            }

            const requestedUrl = this.googleMapsUrl.trim();
            this.resolvingUrl = true;

            try {
                const url = new URL(this.resolveUrl, window.location.origin);
                url.searchParams.set('url', requestedUrl);

                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                });
                const payload = await response.json();

                if (requestedUrl !== this.googleMapsUrl.trim()) return;

                if (!response.ok) {
                    throw new Error(payload.message || 'URL Google Maps tidak dapat diproses.');
                }

                this.candidates = Array.isArray(payload.candidates) ? payload.candidates : [];

                if (this.candidates.length === 1) {
                    this.status = 'Satu kandidat koordinat ditemukan. Pilih untuk menerapkannya.';
                } else if (this.candidates.length > 1) {
                    this.status = 'Beberapa koordinat ditemukan. Pilih titik lokasi yang benar.';
                } else {
                    this.status = 'URL berhasil dibaca, tetapi tidak memuat koordinat. Masukkan koordinat secara manual.';
                }
            } catch (error) {
                if (requestedUrl === this.googleMapsUrl.trim()) {
                    this.error = error.message || 'URL Google Maps tidak dapat diproses.';
                }
            } finally {
                this.resolvingUrl = false;
            }
        },

        chooseCandidate(candidate) {
            this.setCoordinates(candidate.latitude, candidate.longitude);
            this.status = `Menggunakan ${candidate.source_label}. Pastikan titik ini adalah lokasi yang benar.`;

            if (!String(this.address ?? '').trim() && this.reverseUrl) {
                this.reverseGeocode();
            }
        },

        async reverseGeocode() {
            this.error = '';
            this.status = '';

            if (!this.hasCoordinates()) {
                this.error = 'Isi latitude dan longitude yang valid terlebih dahulu.';
                return;
            }

            const requestedLatitude = this.latitude;
            const requestedLongitude = this.longitude;
            const addressRevision = this.addressRevision;
            this.reverseGeocoding = true;

            try {
                const url = new URL(this.reverseUrl, window.location.origin);
                url.searchParams.set('latitude', requestedLatitude);
                url.searchParams.set('longitude', requestedLongitude);

                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                });
                const payload = await response.json();

                if (requestedLatitude !== this.latitude || requestedLongitude !== this.longitude || addressRevision !== this.addressRevision) return;

                if (!response.ok) {
                    throw new Error(payload.message || 'Alamat dari koordinat tidak ditemukan.');
                }

                if (payload.address) {
                    this.address = payload.address;
                    this.status = 'Alamat berhasil ditemukan. Periksa dan koreksi jika diperlukan.';
                } else {
                    this.status = 'Tidak ada alamat yang cocok. Kamu tetap dapat mengisi alamat secara manual.';
                }
            } catch (error) {
                if (requestedLatitude === this.latitude && requestedLongitude === this.longitude && addressRevision === this.addressRevision) {
                    this.error = error.message || 'Reverse geocoding tidak tersedia.';
                }
            } finally {
                this.reverseGeocoding = false;
            }
        },
    };
}
