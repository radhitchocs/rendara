/**
 * Mesin peta OpenLayers — port 1:1 dari wia-umkm:
 *   src/components/map/MapUmkm.tsx      (peta, safe zone, kamera, klik, locate, zoom)
 *   src/components/map/MapMarkers.tsx   (gaya ikon pin)
 *   src/hooks/useMapAnimations.ts       (wiggle & animasi skala pin)
 * Modul ini di-lazy-load oleh map-section.js sehingga OpenLayers tidak ikut bundel awal.
 */
import 'ol/ol.css';
import Feature from 'ol/Feature.js';
import OlMap from 'ol/Map.js';
import View from 'ol/View.js';
import { defaults as defaultControls } from 'ol/control/defaults.js';
import { boundingExtent } from 'ol/extent.js';
import Point from 'ol/geom/Point.js';
import TileLayer from 'ol/layer/Tile.js';
import VectorLayer from 'ol/layer/Vector.js';
import { fromLonLat, toLonLat } from 'ol/proj.js';
import OSM, { ATTRIBUTION as OSM_ATTRIBUTION } from 'ol/source/OSM.js';
import VectorSource from 'ol/source/Vector.js';
import XYZ from 'ol/source/XYZ.js';
import CircleStyle from 'ol/style/Circle.js';
import Fill from 'ol/style/Fill.js';
import Icon from 'ol/style/Icon.js';
import Stroke from 'ol/style/Stroke.js';
import Style from 'ol/style/Style.js';

import pinBoth from '../../images/pins/pin-both.svg?url';
import pinCar from '../../images/pins/pin-car.svg?url';
import pinMotorcycle from '../../images/pins/pin-motorcycle.svg?url';

const PIN_SRC = { car: pinCar, motorcycle: pinMotorcycle, both: pinBoth };
const BASE_SCALE = 0.35;
const SELECTED_SCALE = 0.5;
const SCALE_ANIMATION_DURATION = 300;
const WIGGLE_ANIMATION_DURATION = 600;

/** getSafeZone() wia-umkm. */
export const getSafeZone = () => {
    const w = window.innerWidth;
    if (w < 768) return { top: 80, bottom: 200, left: 20, right: 20 };
    if (w < 1024) return { top: 100, bottom: 100, left: 400, right: 80 };
    return { top: 100, bottom: 100, left: 600, right: 80 };
};

/** createMarkerStyle() wia-umkm. */
const markerStyle = (pinType, rotation = 0, scale = BASE_SCALE) =>
    new Style({
        image: new Icon({ anchor: [0.5, 1], src: PIN_SRC[pinType] || pinBoth, scale, rotation }),
    });

const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

const imageOf = (feature) => {
    const style = feature.getStyle();
    return style && typeof style === 'object' && 'getImage' in style ? style.getImage() : null;
};

export function createMapEngine(options) {
    const {
        target,
        tileKey,
        center,
        zoom,
        minZoom,
        maxZoom,
        onPopoverSelect, // (partner, coordinate) — klik pin: popover langsung
        onMarkerClick, // (partner) — setelah animasi kamera selesai (buka sidebar)
        onDeselect, // klik area kosong
        onZoomChange, // (zoom)
        onViewChange, // ([lon, lat], zoom) — untuk persist
        onPopoverMove, // () — posisi popover perlu dihitung ulang
        safeZone = getSafeZone, // () → {top,bottom,left,right}; mobile memperhitungkan bottom sheet
    } = options;

    const tileSource = tileKey
        ? new XYZ({
              url: `https://tile.thunderforest.com/atlas/{z}/{x}/{y}.png?apikey=${encodeURIComponent(tileKey)}`,
              attributions:
                  'Maps &copy; <a href="https://www.thunderforest.com/" target="_blank" rel="noopener">Thunderforest</a>, ' +
                  'Data ' + OSM_ATTRIBUTION,
              attributionsCollapsible: true,
              maxZoom: 22,
          })
        : new OSM();

    const map = new OlMap({
        target,
        layers: [new TileLayer({ source: tileSource })],
        view: new View({ center: fromLonLat(center), zoom }),
        controls: defaultControls({ zoom: false, attributionOptions: { collapsible: true, collapsed: true } }),
    });

    const vectorSource = new VectorSource();
    const vectorLayer = new VectorLayer({ source: vectorSource, updateWhileAnimating: true, updateWhileInteracting: true });
    map.addLayer(vectorLayer);

    const userSource = new VectorSource();
    map.addLayer(
        new VectorLayer({
            source: userSource,
            style: new Style({
                image: new CircleStyle({
                    radius: 8,
                    fill: new Fill({ color: '#3b82f6' }),
                    stroke: new Stroke({ color: '#ffffff', width: 3 }),
                }),
            }),
        }),
    );

    let selectedFeature = null;
    let isAnimating = false;
    let isInitialRestore = true;
    let wiggleFrame = null;
    let scaleFrame = null;
    let destroyed = false;

    setTimeout(() => (isInitialRestore = false), 500);

    const view = map.getView();
    view.on('change:resolution', () => {
        const z = view.getZoom() ?? zoom;
        onZoomChange?.(z);
        if (!isInitialRestore) onViewChange?.(toLonLat(view.getCenter()), z);
        onPopoverMove?.();
    });
    view.on('change:center', () => {
        if (!isInitialRestore) onViewChange?.(toLonLat(view.getCenter()), view.getZoom());
        onPopoverMove?.();
    });

    /* ---------- animasi pin (useMapAnimations) ---------- */

    const startWiggle = (feature, targetScale) => {
        if (wiggleFrame) cancelAnimationFrame(wiggleFrame);
        const partner = feature.get('data');
        const start = Date.now();
        const maxRotation = Math.PI / 12;
        const startScale = imageOf(feature)?.getScale?.() ?? BASE_SCALE;
        const finalScale = targetScale ?? startScale;

        const animate = () => {
            const progress = Math.min((Date.now() - start) / WIGGLE_ANIMATION_DURATION, 1);
            const rotation = Math.sin(progress * Math.PI * 7) * maxRotation * (1 - progress);
            const scale =
                targetScale !== undefined ? startScale + (finalScale - startScale) * easeOutCubic(progress) : finalScale;
            feature.setStyle(markerStyle(partner.pin_type, rotation, scale));
            vectorLayer.changed();
            if (progress < 1) {
                wiggleFrame = requestAnimationFrame(animate);
            } else {
                feature.setStyle(markerStyle(partner.pin_type, 0, finalScale));
                vectorLayer.changed();
                wiggleFrame = null;
            }
        };
        wiggleFrame = requestAnimationFrame(animate);
    };

    const animateScale = (feature, targetScale) => {
        if (scaleFrame) cancelAnimationFrame(scaleFrame);
        const partner = feature.get('data');
        const start = Date.now();
        const image = imageOf(feature);
        const startScale = image?.getScale?.() ?? BASE_SCALE;
        const rotation = image?.getRotation?.() ?? 0;

        const animate = () => {
            const progress = Math.min((Date.now() - start) / SCALE_ANIMATION_DURATION, 1);
            const scale = startScale + (targetScale - startScale) * easeOutCubic(progress);
            feature.setStyle(markerStyle(partner.pin_type, rotation, scale));
            vectorLayer.changed();
            if (progress < 1) {
                scaleFrame = requestAnimationFrame(animate);
            } else {
                feature.setStyle(markerStyle(partner.pin_type, rotation, targetScale));
                vectorLayer.changed();
                scaleFrame = null;
            }
        };
        scaleFrame = requestAnimationFrame(animate);
    };

    const resetPreviousMarkerScale = () => {
        if (!selectedFeature) return;
        animateScale(selectedFeature, BASE_SCALE);
        selectedFeature.setStyle(markerStyle(selectedFeature.get('data').pin_type, 0, BASE_SCALE));
        vectorLayer.changed();
    };

    /* ---------- kamera ---------- */

    const safeZoneTarget = () => {
        const size = map.getSize();
        if (!size) return null;
        const safe = safeZone();
        const [w, h] = size;
        const x = (safe.left + (w - safe.right)) / 2;
        const top = safe.top;
        const bottom = h - safe.bottom;
        const y = (top + bottom) / 2 + (bottom - top) * 0.2;
        return [x, y];
    };

    const flyToFeature = (feature, done) => {
        const target = safeZoneTarget();
        const coordinate = feature.getGeometry().getCoordinates();
        const targetZoom = Math.max(view.getZoom() || zoom, 16);
        const currentCenter = view.getCenter();
        const markerPixel = map.getPixelFromCoordinate(coordinate);

        isAnimating = true;

        if (!target || !markerPixel || !currentCenter) {
            view.animate({ center: coordinate, zoom: targetZoom, duration: 900 }, () => {
                isAnimating = false;
                done?.();
            });
            return;
        }

        const resolution = view.getResolution() || 1;
        const panTarget = [
            currentCenter[0] - (target[0] - markerPixel[0]) * resolution,
            currentCenter[1] + (target[1] - markerPixel[1]) * resolution,
        ];

        view.animate({ center: panTarget, duration: 600 }, () => {
            const anchor = map.getCoordinateFromPixel(target);
            if (!anchor) {
                isAnimating = false;
                done?.();
                return;
            }
            view.animate({ anchor, zoom: targetZoom, duration: 900 }, () => {
                isAnimating = false;
                done?.();
            });
        });
    };

    const featureFor = (id) => vectorSource.getFeatures().find((f) => f.get('data').id === id);

    /* ---------- interaksi peta ---------- */

    map.on('click', (evt) => {
        const feature = map.forEachFeatureAtPixel(evt.pixel, (f) => f, {
            layerFilter: (layer) => layer === vectorLayer,
        });

        if (feature instanceof Feature) {
            const partner = feature.get('data');
            if (selectedFeature && selectedFeature !== feature) resetPreviousMarkerScale();
            selectedFeature = feature;
            onPopoverSelect?.(partner, feature.getGeometry().getCoordinates(), true);
            if (isAnimating) return;
            startWiggle(feature, SELECTED_SCALE);
            flyToFeature(feature, () => onMarkerClick?.(partner));
            return;
        }

        if (selectedFeature) {
            resetPreviousMarkerScale();
            selectedFeature = null;
        }
        onDeselect?.();
    });

    map.on('pointermove', (evt) => {
        if (isAnimating) return;
        const hit = map.hasFeatureAtPixel(evt.pixel, { layerFilter: (layer) => layer === vectorLayer });
        map.getTargetElement().style.cursor = hit ? 'pointer' : '';
    });

    map.on('movestart', () => {
        if (!isAnimating) resetPreviousMarkerScale();
    });

    /* ---------- API publik ---------- */

    return {
        map,

        /** Ganti seluruh marker (data sudah terfilter). */
        setData(partners, selectedId) {
            vectorSource.clear();
            const features = partners
                .filter((p) => Number.isFinite(p.latitude) && Number.isFinite(p.longitude))
                .map((p) => {
                    const f = new Feature({ geometry: new Point(fromLonLat([p.longitude, p.latitude])), data: p });
                    f.setStyle(markerStyle(p.pin_type, 0, p.id === selectedId ? SELECTED_SCALE : BASE_SCALE));
                    return f;
                });
            vectorSource.addFeatures(features);
            selectedFeature = selectedId ? featureFor(selectedId) || null : null;
        },

        /** moveToUmkm(): dipanggil saat item daftar dipilih. */
        moveTo(partner) {
            const feature = featureFor(partner.id);
            if (!feature) return;
            if (isAnimating && selectedFeature === feature) return;
            isAnimating = false;
            if (selectedFeature && selectedFeature !== feature) resetPreviousMarkerScale();
            selectedFeature = feature;
            startWiggle(feature, SELECTED_SCALE);
            onPopoverSelect?.(partner, feature.getGeometry().getCoordinates(), false);
            flyToFeature(feature);
        },

        clearSelection() {
            resetPreviousMarkerScale();
            selectedFeature = null;
        },

        coordinateOf(partner) {
            return fromLonLat([partner.longitude, partner.latitude]);
        },

        /** Posisi piksel relatif kontainer peta; null bila di luar viewport. */
        pixelOf(coordinate) {
            const pixel = coordinate && map.getPixelFromCoordinate(coordinate);
            const size = map.getSize();
            if (!pixel || !size) return null;
            const [x, y] = pixel;
            if (x < 0 || x > size[0] || y < 0 || y > size[1]) return null;
            return { left: x, top: y };
        },

        /** handleLocate(): muat semua marker (+ titik pengguna) ke safe zone. */
        locate(userLonLat = null) {
            resetPreviousMarkerScale();
            selectedFeature = null;
            userSource.clear();
            const coords = vectorSource.getFeatures().map((f) => f.getGeometry().getCoordinates());
            if (userLonLat) {
                const userCoord = fromLonLat(userLonLat);
                userSource.addFeature(new Feature({ geometry: new Point(userCoord) }));
                coords.push(userCoord);
            }
            if (coords.length === 0) return;
            const safe = safeZone();
            view.fit(boundingExtent(coords), {
                padding: [safe.top, safe.right, safe.bottom, safe.left],
                maxZoom: 15,
                duration: 1000,
            });
        },

        zoomIn() {
            const z = view.getZoom() || 0;
            const next = Math.min(z + 1, maxZoom);
            if (next !== z) view.animate({ zoom: next, duration: 250 });
        },

        zoomOut() {
            const z = view.getZoom() || 0;
            const next = Math.max(z - 1, minZoom);
            if (next !== z) view.animate({ zoom: next, duration: 250 });
        },

        updateSize() {
            if (!destroyed) map.updateSize();
        },

        destroy() {
            destroyed = true;
            if (wiggleFrame) cancelAnimationFrame(wiggleFrame);
            if (scaleFrame) cancelAnimationFrame(scaleFrame);
            map.setTarget(undefined);
        },
    };
}
