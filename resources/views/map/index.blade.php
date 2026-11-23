@extends('layouts.app')

@section('title', 'Peta Mitra Rental Mobil & Motor - Rendara')
@section('meta_description', 'Temukan lokasi mitra rental mobil dan motor terdekat di sekitarmu. Cek ketersediaan armada, jam operasional, dan booking online langsung dengan mudah.')

@section('content')
<div class="relative w-full h-[calc(100vh-5rem)] flex flex-col md:flex-row overflow-hidden bg-slate-900" 
     x-data="rendaraMap()">

    <!-- Left Floating Sidebar (Desktop) / Bottom Sheet (Mobile) -->
    <div class="w-full md:w-96 lg:w-[420px] h-1/2 md:h-full bg-white z-20 shadow-2xl flex flex-col border-r border-slate-200 transition-all duration-300">
        
        <!-- Sidebar Header & Filters -->
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/80 backdrop-blur">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h1 class="text-lg font-black text-slate-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        Peta Mitra Rental
                    </h1>
                    <p class="text-xs text-slate-500">
                        <span x-text="loading ? 'Memuat data...' : partners.length + ' mitra rental ditemukan'"></span>
                    </p>
                </div>

                <!-- Geolocation Button -->
                <button @click="getCurrentLocation()" 
                        type="button" 
                        class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-amber-50 hover:border-amber-300 text-slate-700 hover:text-amber-600 transition-all shadow-sm"
                        title="Cari Mitra Terdekat dari Saya">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" x-show="locating" class="animate-spin"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" x-show="!locating"/>
                    </svg>
                </button>
            </div>

            <!-- Search Input -->
            <div class="relative mb-3">
                <input type="text" 
                       x-model="searchQuery" 
                       @input.debounce.400ms="fetchPartners()"
                       placeholder="Cari nama mitra atau area (cth: Rungkut, Gubeng)..." 
                       class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 bg-white shadow-sm">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>

            <!-- Filter Type Chips (All, Car, Motorcycle) -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                <button type="button" 
                        @click="setType('all')"
                        :class="selectedType === 'all' ? 'bg-amber-500 text-slate-950 font-bold shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-colors shrink-0">
                    Semua Kendaraan
                </button>
                <button type="button" 
                        @click="setType('car')"
                        :class="selectedType === 'car' ? 'bg-amber-500 text-slate-950 font-bold shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-colors shrink-0 flex items-center gap-1">
                    <span>🚗</span> Mobil
                </button>
                <button type="button" 
                        @click="setType('motorcycle')"
                        :class="selectedType === 'motorcycle' ? 'bg-amber-500 text-slate-950 font-bold shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-colors shrink-0 flex items-center gap-1">
                    <span>🛵</span> Motor
                </button>
            </div>

            <!-- Date Filter Toggle -->
            <div class="mt-2.5 pt-2.5 border-t border-slate-200/60" x-data="{ showDates: false }">
                <button type="button" 
                        @click="showDates = !showDates" 
                        class="text-xs text-amber-600 font-semibold flex items-center justify-between w-full">
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Filter Ketersediaan Tanggal
                    </span>
                    <svg class="w-3.5 h-3.5 transform transition-transform" :class="showDates ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div x-show="showDates" class="grid grid-cols-2 gap-2 mt-2" x-cloak>
                    <div>
                        <label class="text-[10px] uppercase font-bold text-slate-500">Mulai</label>
                        <input type="date" x-model="startDate" @change="fetchPartners()" class="w-full text-xs p-1.5 rounded border border-slate-200">
                    </div>
                    <div>
                        <label class="text-[10px] uppercase font-bold text-slate-500">Selesai</label>
                        <input type="date" x-model="endDate" @change="fetchPartners()" class="w-full text-xs p-1.5 rounded border border-slate-200">
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar List Items (Scrollable) -->
        <div class="flex-1 overflow-y-auto divide-y divide-slate-100 p-3 space-y-3">
            <template x-if="loading">
                <div class="py-12 text-center text-slate-400">
                    <div class="w-8 h-8 border-2 border-amber-500 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
                    <p class="text-xs">Memuat data mitra...</p>
                </div>
            </template>

            <template x-if="!loading && partners.length === 0">
                <div class="py-12 text-center text-slate-400">
                    <svg class="w-12 h-12 mx-auto mb-2 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-sm font-bold text-slate-700">Tidak ada mitra ditemukan</p>
                    <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci atau filter tipe kendaraan.</p>
                </div>
            </template>

            <template x-for="partner in partners" :key="partner.id">
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 hover:border-amber-400 hover:shadow-md transition-all cursor-pointer"
                     :class="selectedPartner?.id === partner.id ? 'ring-2 ring-amber-500 bg-amber-50/20' : ''"
                     @click="focusPartner(partner)">
                    
                    <div class="flex items-start gap-3">
                        <img :src="partner.logo_url" 
                             :alt="partner.name" 
                             class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0 bg-slate-100">
                        
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-1">
                                <h3 class="text-sm font-bold text-slate-900 truncate hover:text-amber-600" x-text="partner.name"></h3>
                                
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                                      :class="partner.is_open_now ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                                      x-text="partner.is_open_now ? 'Buka' : 'Tutup'">
                                </span>
                            </div>

                            <p class="text-xs text-slate-500 line-clamp-1 mt-0.5" x-text="partner.address"></p>
                            
                            <template x-if="partner.distance_km">
                                <p class="text-[11px] font-bold text-amber-600 mt-0.5" x-text="partner.distance_km + ' km dari Anda'"></p>
                            </template>

                            <!-- Fleet Count & Rate -->
                            <div class="flex items-center justify-between mt-2.5 pt-2 border-t border-slate-100">
                                <div class="flex items-center gap-1.5 text-[11px] text-slate-600">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 font-semibold" x-text="partner.cars_count + ' Mobil'"></span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 font-semibold" x-text="partner.motorcycles_count + ' Motor'"></span>
                                </div>

                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 block">Mulai</span>
                                    <span class="text-xs font-black text-slate-900" x-text="partner.min_daily_rate ? 'Rp ' + Number(partner.min_daily_rate).toLocaleString('id-ID') : '-'"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="grid grid-cols-3 gap-1.5 mt-3 pt-2.5 border-t border-slate-100">
                        <a :href="'https://wa.me/' + partner.whatsapp" 
                           target="_blank" 
                           @click.stop
                           class="flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg text-[11px] font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100">
                            <span>WA</span>
                        </a>

                        <a :href="'https://www.google.com/maps/dir/?api=1&destination=' + partner.latitude + ',' + partner.longitude" 
                           target="_blank" 
                           @click.stop
                           class="flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200">
                            <span>Rute</span>
                        </a>

                        <a :href="'/mitra/' + partner.slug" 
                           @click.stop
                           class="flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg text-[11px] font-bold bg-amber-400 text-slate-950 hover:bg-amber-500 shadow-sm">
                            <span>Armada</span>
                        </a>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Map Canvas -->
    <div class="flex-1 w-full h-1/2 md:h-full relative z-10" id="map"></div>

</div>

<script>
function rendaraMap() {
    return {
        map: null,
        markersLayer: null,
        partners: [],
        selectedPartner: null,
        searchQuery: '',
        selectedType: 'all',
        startDate: '',
        endDate: '',
        userLocation: null,
        loading: false,
        locating: false,

        init() {
            this.$nextTick(() => {
                this.initMap();
                this.fetchPartners();
            });
        },

        initMap() {
            if (this.map) return;

            // Default center Surabaya
            this.map = L.map('map', {
                center: [-7.2575, 112.7521],
                zoom: 12,
                zoomControl: false
            });

            L.control.zoom({ position: 'bottomright' }).addTo(this.map);

            // OpenStreetMap tile layer
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(this.map);

            this.markersLayer = L.layerGroup().addTo(this.map);
        },

        setType(type) {
            this.selectedType = type;
            this.fetchPartners();
        },

        async fetchPartners() {
            this.loading = true;
            try {
                const params = new URLSearchParams();
                if (this.selectedType && this.selectedType !== 'all') params.append('type', this.selectedType);
                if (this.searchQuery) params.append('q', this.searchQuery);
                if (this.startDate) params.append('start_date', this.startDate);
                if (this.endDate) params.append('end_date', this.endDate);
                if (this.userLocation) {
                    params.append('near', `${this.userLocation.lat},${this.userLocation.lng}`);
                }

                const res = await fetch(`/peta/data?${params.toString()}`);
                const data = await res.json();
                this.partners = data;
                this.renderMarkers();
            } catch (err) {
                console.error('Error fetching partner data:', err);
            } finally {
                this.loading = false;
            }
        },

        renderMarkers() {
            if (!this.markersLayer) return;
            this.markersLayer.clearLayers();

            const bounds = [];

            this.partners.forEach(partner => {
                let pinIconUrl = '/images/pins/pin-both.svg';
                if (partner.pin_type === 'car') pinIconUrl = '/images/pins/pin-car.svg';
                else if (partner.pin_type === 'motorcycle') pinIconUrl = '/images/pins/pin-motorcycle.svg';

                const icon = L.icon({
                    iconUrl: pinIconUrl,
                    iconSize: [36, 46],
                    iconAnchor: [18, 46],
                    popupAnchor: [0, -42]
                });

                const marker = L.marker([partner.latitude, partner.longitude], { icon: icon });
                bounds.push([partner.latitude, partner.longitude]);

                const popupContent = `
                    <div style="font-family: inherit; width: 220px;">
                        <h4 style="font-weight: 800; font-size: 14px; margin-bottom: 4px; color: #0f172a;">${partner.name}</h4>
                        <p style="font-size: 11px; color: #64748b; margin-bottom: 8px;">${partner.address}</p>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <span style="font-size: 10px; font-weight: 700; background: #fef3c7; color: #92400e; padding: 2px 6px; rounded: 4px;">
                                ${partner.cars_count} Mobil &bull; ${partner.motorcycles_count} Motor
                            </span>
                            <span style="font-size: 12px; font-weight: 800; color: #0f172a;">
                                ${partner.min_daily_rate ? 'Rp ' + Number(partner.min_daily_rate).toLocaleString('id-ID') : '-'}
                            </span>
                        </div>
                        <a href="/mitra/${partner.slug}" style="display: block; text-align: center; background: #f59e0b; color: #020617; font-weight: 700; font-size: 11px; padding: 6px; border-radius: 8px; text-decoration: none;">
                            Lihat Unit Armada &rarr;
                        </a>
                    </div>
                `;

                marker.bindPopup(popupContent);
                marker.on('click', () => {
                    this.selectedPartner = partner;
                });

                this.markersLayer.addLayer(marker);
            });

            if (bounds.length > 0 && !this.userLocation) {
                this.map.fitBounds(bounds, { padding: [40, 40] });
            }
        },

        focusPartner(partner) {
            this.selectedPartner = partner;
            this.map.setView([partner.latitude, partner.longitude], 15, { animate: true });
            
            // Find and open popup
            this.markersLayer.eachLayer(layer => {
                if (layer.getLatLng().lat === partner.latitude && layer.getLatLng().lng === partner.longitude) {
                    layer.openPopup();
                }
            });
        },

        getCurrentLocation() {
            if (!navigator.geolocation) {
                alert('Geolocation tidak didukung pada browser Anda.');
                return;
            }

            this.locating = true;
            navigator.geolocation.getCurrentPosition(
                pos => {
                    this.locating = false;
                    this.userLocation = {
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude
                    };

                    // User pin
                    L.circleMarker([this.userLocation.lat, this.userLocation.lng], {
                        radius: 8,
                        fillColor: '#3b82f6',
                        color: '#ffffff',
                        weight: 3,
                        opacity: 1,
                        fillOpacity: 0.9
                    }).addTo(this.map).bindPopup('Lokasi Anda Saat Ini').openPopup();

                    this.map.setView([this.userLocation.lat, this.userLocation.lng], 13);
                    this.fetchPartners();
                },
                err => {
                    this.locating = false;
                    alert('Gagal mengambil lokasi: ' + err.message);
                }
            );
        }
    };
}
</script>
@endsection
