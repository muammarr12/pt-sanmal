import L from 'leaflet';
import markerIconUrl from 'leaflet/dist/images/marker-icon.png';
import markerIconRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadowUrl from 'leaflet/dist/images/marker-shadow.png';
import 'leaflet/dist/leaflet.css';

delete L.Icon.Default.prototype._getIconUrl;

L.Icon.Default.mergeOptions({
    iconUrl: markerIconUrl,
    iconRetinaUrl: markerIconRetinaUrl,
    shadowUrl: markerShadowUrl,
});

export default function locationAddressPicker(config) {
    return {
        address: config.initialAddress ?? '',
        latitude: config.initialLatitude ?? '',
        longitude: config.initialLongitude ?? '',
        autocompleteUrl: config.autocompleteUrl,
        reverseUrl: config.reverseUrl,
        tileUrl: config.tileUrl,
        suggestions: [],
        noResults: false,
        searching: false,
        reverseGeocoding: false,
        mapError: false,
        searchError: '',
        map: null,
        marker: null,
        searchController: null,
        reverseController: null,
        addressRevision: 0,

        init() {
            this.$nextTick(() => this.initMap());
        },

        initMap() {
            if (!this.$refs.map || this.map) return;

            const hasCoordinates = this.hasCoordinates();
            const initialPoint = hasCoordinates
                ? [Number(this.latitude), Number(this.longitude)]
                : [-5.147665, 119.432732];

            this.map = L.map(this.$refs.map, {
                scrollWheelZoom: false,
                zoomControl: true,
            }).setView(initialPoint, hasCoordinates ? 16 : 12);

            const tiles = L.tileLayer(this.tileUrl, {
                minZoom: 3,
                maxZoom: 20,
                attribution: '&copy; <a href="https://www.geoapify.com/" target="_blank" rel="noopener noreferrer">Geoapify</a> &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>',
            }).addTo(this.map);

            tiles.on('tileerror', () => {
                this.mapError = true;
            });

            this.map.on('click', (event) => {
                this.setPoint(event.latlng.lat, event.latlng.lng, true);
            });

            if (hasCoordinates) {
                this.updateMarker(initialPoint[0], initialPoint[1]);
            }

            this.$nextTick(() => this.map?.invalidateSize());
        },

        hasCoordinates() {
            return this.latitude !== '' && this.latitude !== null
                && this.longitude !== '' && this.longitude !== null
                && Number.isFinite(Number(this.latitude))
                && Number.isFinite(Number(this.longitude));
        },

        addressChanged() {
            this.addressRevision += 1;
            this.noResults = false;
            this.searchError = '';
        },

        async search() {
            this.searchError = '';
            this.noResults = false;
            this.suggestions = [];

            const query = this.address.trim();
            if (query.length < 3) {
                this.searchController?.abort();
                this.searching = false;
                return;
            }

            this.searchController?.abort();
            const controller = new AbortController();
            this.searchController = controller;
            this.searching = true;

            try {
                const url = new URL(this.autocompleteUrl, window.location.origin);
                url.searchParams.set('query', query);

                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });

                if (!response.ok) throw new Error('Pencarian alamat tidak tersedia.');

                const payload = await response.json();
                if (query === this.address.trim()) {
                    this.suggestions = Array.isArray(payload.suggestions) ? payload.suggestions : [];
                    this.noResults = this.suggestions.length === 0;
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    this.searchError = error.message || 'Pencarian alamat tidak tersedia.';
                }
            } finally {
                if (this.searchController === controller) this.searching = false;
            }
        },

        chooseSuggestion(suggestion) {
            this.addressRevision += 1;
            this.address = suggestion.label;
            this.latitude = Number(suggestion.latitude).toFixed(7);
            this.longitude = Number(suggestion.longitude).toFixed(7);
            this.suggestions = [];
            this.searchController?.abort();
            this.updateMarker(Number(this.latitude), Number(this.longitude), 17);
        },

        setPoint(latitude, longitude, resolveAddress = false) {
            this.latitude = Number(latitude).toFixed(7);
            this.longitude = Number(longitude).toFixed(7);
            this.updateMarker(Number(this.latitude), Number(this.longitude), 17);

            if (resolveAddress) this.reverseGeocode();
        },

        updateMarker(latitude, longitude, zoom = null) {
            if (!this.map) return;

            const point = [latitude, longitude];

            if (!this.marker) {
                this.marker = L.marker(point, { draggable: true }).addTo(this.map);
                this.marker.on('dragend', () => {
                    const position = this.marker.getLatLng();
                    this.setPoint(position.lat, position.lng, true);
                });
            } else {
                this.marker.setLatLng(point);
            }

            if (zoom !== null) this.map.setView(point, zoom);
        },

        syncMarkerFromInputs() {
            if (!this.hasCoordinates()) {
                this.marker?.remove();
                this.marker = null;
                return;
            }

            this.updateMarker(Number(this.latitude), Number(this.longitude), 16);
        },

        async reverseGeocode() {
            if (!this.hasCoordinates()) return;

            this.reverseController?.abort();
            const controller = new AbortController();
            this.reverseController = controller;
            this.reverseGeocoding = true;
            const revision = this.addressRevision;

            try {
                const url = new URL(this.reverseUrl, window.location.origin);
                url.searchParams.set('latitude', this.latitude);
                url.searchParams.set('longitude', this.longitude);

                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });

                if (!response.ok) throw new Error('Alamat titik ini belum dapat ditemukan.');

                const payload = await response.json();
                if (revision === this.addressRevision && payload.address) {
                    this.address = payload.address;
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    this.searchError = error.message || 'Alamat titik ini belum dapat ditemukan.';
                }
            } finally {
                if (this.reverseController === controller) this.reverseGeocoding = false;
            }
        },

        clearLocation() {
            this.addressRevision += 1;
            this.searchController?.abort();
            this.reverseController?.abort();
            this.address = '';
            this.latitude = '';
            this.longitude = '';
            this.suggestions = [];
            this.noResults = false;
            this.searchError = '';
            this.marker?.remove();
            this.marker = null;
            this.map?.setView([-5.147665, 119.432732], 12);
        },

        destroy() {
            this.searchController?.abort();
            this.reverseController?.abort();
            this.map?.remove();
            this.map = null;
            this.marker = null;
        },
    };
}
