(function () {
    'use strict';

    const mapElement = document.getElementById('community-map');
    const status = document.getElementById('map-status');
    const retryButton = document.getElementById('map-retry');
    if (!mapElement || !status || !retryButton) {
        return;
    }
    if (typeof L === 'undefined') {
        status.textContent = 'The map library could not be loaded. Check your connection and reload the page.';
        return;
    }

    const map = L.map(mapElement).setView([12.8797, 121.774], 6);
    const markerLayer = L.layerGroup().addTo(map);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    function safeText(parent, tag, text) {
        const element = document.createElement(tag);
        element.textContent = text;
        parent.appendChild(element);
        return element;
    }

    function makePopup(location) {
        const content = document.createElement('div');
        const areas = (location.areas || []).join(' / ');
        safeText(content, 'strong', areas || 'Approximate area');
        safeText(content, 'p', `Male pig owners: ${location.accounts.male_owner}`);
        safeText(content, 'p', `Female pig owners: ${location.accounts.female_owner}`);
        safeText(content, 'p', `Veterinary providers: ${location.accounts.veterinarian}`);
        safeText(content, 'p', `Service listings: ${location.service_listings}`);
        safeText(content, 'small', 'Approximate area only; no account details are shown.');
        return content;
    }

    function combineNearbyLocations(locations) {
        const grouped = new Map();
        locations.forEach((location) => {
            const key = `${Number(location.latitude).toFixed(2)},${Number(location.longitude).toFixed(2)}`;
            if (!grouped.has(key)) {
                grouped.set(key, {
                    ...location,
                    accounts: { ...location.accounts },
                    areas: [`${location.barangay}, ${location.municipality}, ${location.province}`]
                });
                return;
            }
            const group = grouped.get(key);
            Object.keys(group.accounts).forEach((role) => {
                group.accounts[role] += Number(location.accounts[role] || 0);
            });
            group.service_listings += Number(location.service_listings || 0);
            const areaName = `${location.barangay}, ${location.municipality}, ${location.province}`;
            if (!group.areas.includes(areaName)) {
                group.areas.push(areaName);
            }
        });
        return Array.from(grouped.values());
    }

    async function loadLocations() {
        retryButton.hidden = true;
        status.textContent = 'Loading public locations...';
        try {
            const response = await fetch('map_data.php', { headers: { Accept: 'application/json' } });
            if (!response.ok) {
                throw new Error(`Public map data request failed (${response.status}).`);
            }
            const data = await response.json();
            if (!data || !Array.isArray(data.locations)) {
                throw new Error('Public map data has an unexpected format.');
            }
            const locations = combineNearbyLocations(data.locations);
            markerLayer.clearLayers();
            locations.forEach((location) => {
                const marker = L.marker([Number(location.latitude), Number(location.longitude)]);
                marker.bindPopup(makePopup(location));
                marker.addTo(markerLayer);
            });
            if (locations.length) {
                const bounds = L.latLngBounds(locations.map((location) => [Number(location.latitude), Number(location.longitude)]));
                map.fitBounds(bounds.pad(0.15), { maxZoom: 12 });
                status.textContent = `${locations.length} approximate area pin${locations.length === 1 ? '' : 's'} shown.`;
            } else {
                status.textContent = 'No participating public areas are available yet. Users can opt in from their profile.';
            }
        } catch (error) {
            console.error('Unable to load public map locations:', error);
            status.textContent = 'Public locations could not be loaded. Check your connection and try again.';
            retryButton.hidden = false;
        }
    }

    retryButton.addEventListener('click', loadLocations);
    loadLocations();
}());
