(function () {
    'use strict';

    const GEOJSON_ROOT = 'https://raw.githubusercontent.com/faeldon/philippines-json-maps/master/latest/geojson';
    const files = new Map();
    const countryFile = `${GEOJSON_ROOT}/country/lowres/country.0.001.json`;

    function fetchCollection(url) {
        if (!files.has(url)) {
            const request = fetch(url).then((response) => {
                if (!response.ok) {
                    throw new Error(`Location data request failed (${response.status}).`);
                }
                return response.json();
            }).then((collection) => {
                if (!collection || !Array.isArray(collection.features)) {
                    throw new Error('The location data has an unexpected format.');
                }
                return collection;
            }).catch((error) => {
                files.delete(url);
                throw error;
            });
            files.set(url, request);
        }
        return files.get(url);
    }

    function code(value) {
        return value === undefined || value === null ? '' : String(value);
    }

    function uniqueOptions(features, codeKey, nameKey) {
        const options = new Map();
        features.forEach((feature) => {
            const properties = feature.properties || {};
            const value = code(properties[codeKey]);
            const label = String(properties[nameKey] || '').trim();
            if (value && label && !options.has(value)) {
                options.set(value, label);
            }
        });
        return Array.from(options, ([value, label]) => ({ value, label }))
            .sort((first, second) => first.label.localeCompare(second.label));
    }

    async function getProvinces() {
        const country = await fetchCollection(countryFile);
        const regions = uniqueOptions(country.features, 'adm1_psgc', 'adm1_en');
        const regionalFiles = await Promise.all(regions.map((region) => {
            const fileCode = String(Number(region.value));
            const url = `${GEOJSON_ROOT}/regions/lowres/provdists-region-${fileCode}.0.001.json`;
            return fetchCollection(url);
        }));
        return uniqueOptions(regionalFiles.flatMap((collection) => collection.features).filter((feature) => {
            return feature.properties && feature.properties.geo_level === 'Prov';
        }), 'adm2_psgc', 'adm2_en');
    }

    function ringCenter(ring) {
        let twiceArea = 0;
        let longitudeTotal = 0;
        let latitudeTotal = 0;
        for (let index = 0; index < ring.length; index += 1) {
            const current = ring[index];
            const next = ring[(index + 1) % ring.length];
            const cross = current[0] * next[1] - next[0] * current[1];
            twiceArea += cross;
            longitudeTotal += (current[0] + next[0]) * cross;
            latitudeTotal += (current[1] + next[1]) * cross;
        }
        if (Math.abs(twiceArea) < 1e-12) {
            return null;
        }
        return {
            area: Math.abs(twiceArea / 2),
            longitude: longitudeTotal / (3 * twiceArea),
            latitude: latitudeTotal / (3 * twiceArea)
        };
    }

    function polygonCenter(rings) {
        let area = 0;
        let longitudeTotal = 0;
        let latitudeTotal = 0;
        rings.forEach((ring, index) => {
            const center = ringCenter(ring);
            if (!center) {
                return;
            }
            const weight = index === 0 ? center.area : -center.area;
            area += weight;
            longitudeTotal += center.longitude * weight;
            latitudeTotal += center.latitude * weight;
        });
        return area > 0 ? {
            area,
            longitude: longitudeTotal / area,
            latitude: latitudeTotal / area
        } : null;
    }

    function featureCenter(feature) {
        const geometry = feature.geometry || {};
        const polygons = geometry.type === 'Polygon'
            ? [geometry.coordinates]
            : geometry.type === 'MultiPolygon' ? geometry.coordinates : [];
        let area = 0;
        let longitudeTotal = 0;
        let latitudeTotal = 0;
        polygons.forEach((rings) => {
            const center = polygonCenter(rings);
            if (!center) {
                return;
            }
            area += center.area;
            longitudeTotal += center.longitude * center.area;
            latitudeTotal += center.latitude * center.area;
        });
        if (area > 0) {
            return {
                latitude: latitudeTotal / area,
                longitude: longitudeTotal / area
            };
        }

        const points = [];
        const visit = (coordinates) => {
            if (Array.isArray(coordinates) && typeof coordinates[0] === 'number') {
                points.push(coordinates);
            } else if (Array.isArray(coordinates)) {
                coordinates.forEach(visit);
            }
        };
        visit(geometry.coordinates);
        if (!points.length) {
            throw new Error('The selected barangay has no map geometry.');
        }
        const longitudes = points.map((point) => point[0]);
        const latitudes = points.map((point) => point[1]);
        return {
            latitude: (Math.min(...latitudes) + Math.max(...latitudes)) / 2,
            longitude: (Math.min(...longitudes) + Math.max(...longitudes)) / 2
        };
    }

    function setOptions(select, options, placeholder, selectedValue) {
        select.replaceChildren(new Option(placeholder, ''));
        options.forEach((option) => select.add(new Option(option.label, option.value)));
        select.disabled = false;
        if (selectedValue && options.some((option) => option.value === selectedValue)) {
            select.value = selectedValue;
        }
    }

    function initializePicker(picker) {
        const prefix = picker.dataset.locationPrefix;
        const province = picker.querySelector('[data-location-level="province"]');
        const municipality = picker.querySelector('[data-location-level="municipality"]');
        const barangay = picker.querySelector('[data-location-level="barangay"]');
        const status = picker.querySelector('[data-location-status]');
        const hiddenName = (level) => picker.querySelector(`[data-location-name="${level}"]`);
        const latitude = picker.querySelector('[data-location-coordinate="latitude"]');
        const longitude = picker.querySelector('[data-location-coordinate="longitude"]');
        let barangayFeatures = new Map();
        let provinceRequest = 0;
        let municipalityRequest = 0;

        const reportError = (error) => {
            picker.dataset.locationError = 'true';
            status.textContent = 'The location list could not be loaded. Check your connection and reload the page.';
            console.error(`Unable to load ${prefix} location data:`, error);
        };
        const clearCoordinates = () => {
            latitude.value = '';
            longitude.value = '';
        };
        const resetSelect = (select, placeholder) => {
            select.replaceChildren(new Option(placeholder, ''));
            select.disabled = true;
        };
        const resetBarangay = () => {
            resetSelect(barangay, 'Select barangay');
            hiddenName('barangay').value = '';
            barangayFeatures = new Map();
            clearCoordinates();
        };
        const resetMunicipality = () => {
            resetSelect(municipality, 'Select municipality / city');
            hiddenName('municipality').value = '';
            resetBarangay();
        };

        resetSelect(province, 'Loading provinces...');
        resetMunicipality();

        province.addEventListener('change', async () => {
            const requestId = ++provinceRequest;
            const selected = province.options[province.selectedIndex];
            hiddenName('province').value = selected && selected.value ? selected.textContent : '';
            resetMunicipality();
            if (!province.value) {
                status.textContent = 'Choose a province to continue.';
                return;
            }
            status.textContent = 'Loading municipalities and cities...';
            try {
                const provinceCode = province.value;
                const url = `${GEOJSON_ROOT}/provdists/lowres/municities-provdist-${String(Number(provinceCode))}.0.001.json`;
                const collection = await fetchCollection(url);
                if (requestId !== provinceRequest || province.value !== provinceCode) {
                    return;
                }
                const options = uniqueOptions(collection.features.filter((feature) => {
                    return feature.properties && feature.properties.geo_level === 'Mun';
                }), 'adm3_psgc', 'adm3_en');
                setOptions(municipality, options, 'Select municipality / city', '');
                status.textContent = 'Choose your municipality or city.';
            } catch (error) {
                if (requestId === provinceRequest) {
                    reportError(error);
                }
            }
        });

        municipality.addEventListener('change', async () => {
            const requestId = ++municipalityRequest;
            const selected = municipality.options[municipality.selectedIndex];
            hiddenName('municipality').value = selected && selected.value ? selected.textContent : '';
            resetBarangay();
            if (!municipality.value) {
                status.textContent = 'Choose a municipality or city to continue.';
                return;
            }
            status.textContent = 'Loading barangays...';
            try {
                const municipalityCode = municipality.value;
                const url = `${GEOJSON_ROOT}/municities/lowres/bgysubmuns-municity-${String(Number(municipalityCode))}.0.001.json`;
                const collection = await fetchCollection(url);
                if (requestId !== municipalityRequest || municipality.value !== municipalityCode) {
                    return;
                }
                const features = collection.features.filter((feature) => {
                    return feature.properties && feature.properties.geo_level === 'Bgy';
                });
                barangayFeatures = new Map(features.map((feature) => [code(feature.properties.adm4_psgc), feature]));
                const options = uniqueOptions(features, 'adm4_psgc', 'adm4_en');
                setOptions(barangay, options, 'Select barangay', '');
                status.textContent = 'Choose your barangay to finish.';
            } catch (error) {
                if (requestId === municipalityRequest) {
                    reportError(error);
                }
            }
        });

        barangay.addEventListener('change', () => {
            const selected = barangay.options[barangay.selectedIndex];
            hiddenName('barangay').value = selected && selected.value ? selected.textContent : '';
            clearCoordinates();
            if (!barangay.value) {
                status.textContent = 'Choose your barangay to finish.';
                return;
            }
            try {
                const center = featureCenter(barangayFeatures.get(barangay.value));
                latitude.value = center.latitude.toFixed(6);
                longitude.value = center.longitude.toFixed(6);
                status.textContent = 'Approximate barangay-area pin is ready for the map.';
            } catch (error) {
                reportError(error);
            }
        });

        (async () => {
            try {
                const options = await getProvinces();
                setOptions(province, options, 'Select province / district', province.dataset.selected || '');
                if (!province.value) {
                    status.textContent = 'Choose your province, municipality, and barangay.';
                    return;
                }
                province.dispatchEvent(new Event('change'));
                await new Promise((resolve) => {
                    const waitForMunicipality = () => {
                        if (!municipality.disabled || picker.dataset.locationError) {
                            resolve();
                        } else {
                            window.setTimeout(waitForMunicipality, 50);
                        }
                    };
                    waitForMunicipality();
                });
                if (!municipality.disabled && municipality.dataset.selected) {
                    municipality.value = municipality.dataset.selected;
                    municipality.dispatchEvent(new Event('change'));
                    await new Promise((resolve) => {
                        const waitForBarangay = () => {
                            if (!barangay.disabled || picker.dataset.locationError) {
                                resolve();
                            } else {
                                window.setTimeout(waitForBarangay, 50);
                            }
                        };
                        waitForBarangay();
                    });
                    if (!barangay.disabled && barangay.dataset.selected) {
                        barangay.value = barangay.dataset.selected;
                        barangay.dispatchEvent(new Event('change'));
                    }
                }
            } catch (error) {
                reportError(error);
            }
        })();
    }

    document.querySelectorAll('[data-location-picker]').forEach(initializePicker);

    document.addEventListener('submit', (event) => {
        const pickers = Array.from(event.target.querySelectorAll('[data-location-picker]'));
        if (!pickers.length) {
            return;
        }
        const canKeepSavedLocation = (picker) => {
            return picker.dataset.locationError
                && picker.dataset.locationAllowExisting === 'true'
                && picker.dataset.locationExisting === 'true';
        };
        const incomplete = pickers.some((picker) => {
            if (canKeepSavedLocation(picker)) {
                return false;
            }
            return picker.dataset.locationError
                || !picker.querySelector('[data-location-level="province"]').value
                || !picker.querySelector('[data-location-level="municipality"]').value
                || !picker.querySelector('[data-location-level="barangay"]').value
                || !picker.querySelector('[data-location-coordinate="latitude"]').value
                || !picker.querySelector('[data-location-coordinate="longitude"]').value;
        });
        if (incomplete) {
            event.preventDefault();
            const status = pickers.find((picker) => {
                return picker.dataset.locationError
                    || !picker.querySelector('[data-location-coordinate="latitude"]').value;
            });
            if (status) {
                status.querySelector('[data-location-status]').textContent = status.dataset.locationError
                    ? 'Location data is unavailable. Reload the page before submitting.'
                    : 'Select a province, municipality, and barangay before submitting.';
                status.querySelector('[data-location-level="province"]').focus();
            }
        } else {
            pickers.filter(canKeepSavedLocation).forEach((picker) => {
                picker.querySelector('[data-location-status]').textContent = 'Location data is unavailable. Your saved location will be kept, and your profile changes can still be saved.';
            });
        }
    });
}());
