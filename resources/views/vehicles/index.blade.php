@extends('layouts.app')

@section('title', 'Katalog Armada Mobil - Rendara Rental Mobil')
@section('meta_description', 'Pilih dari berbagai pilihan mobil terawat: Avanza, Innova, Xpander, Brio, hingga Fortuner. Lepas kunci atau dengan sopir berpengalaman.')

@section('content')
<!-- Header Banner -->
<div class="bg-white pt-12">
    <div class="container mx-auto max-w-6xl px-6">
        <div class="max-w-2xl">
            <span class="rd-eyebrow">Armada Lengkap</span>
            <h1 class="rd-title mt-2">Katalog Armada</h1>
            <p class="rd-subtitle mt-3">
                Pilih unit kendaraan yang sesuai dengan kebutuhan perjalanan Anda. Cek ketersediaan berdasarkan tanggal sewa Anda.
            </p>
        </div>
    </div>
</div>

<div class="container mx-auto max-w-6xl px-6 py-10">
    <!-- Filter Bar Card -->
    <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm mb-8">
        <form action="{{ route('vehicles.index') }}" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <!-- Tipe Kendaraan -->
                <div>
                    <label for="filter_type" class="rd-label">
                        Tipe
                    </label>
                    <select id="filter_type" name="type" class="rd-input bg-white">
                        <option value="all" {{ ($selectedType ?? 'all') === 'all' ? 'selected' : '' }}>Semua Tipe</option>
                        <option value="car" {{ ($selectedType ?? '') === 'car' ? 'selected' : '' }}>Mobil</option>
                        <option value="motorcycle" {{ ($selectedType ?? '') === 'motorcycle' ? 'selected' : '' }}>Motor</option>
                    </select>
                </div>

                <!-- Mitra Rental -->
                <div>
                    <label for="filter_partner" class="rd-label">
                        Mitra Rental
                    </label>
                    <select id="filter_partner" name="partner" class="rd-input bg-white">
                        <option value="">Semua Mitra</option>
                        @foreach($partners as $partner)
                            <option value="{{ $partner->id }}" {{ (string)($selectedPartner ?? '') === (string)$partner->id ? 'selected' : '' }}>
                                {{ $partner->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Tanggal Mulai -->
                <div>
                    <label for="filter_start_date" class="rd-label">
                        Tgl Ambil
                    </label>
                    <input type="date" 
                           id="filter_start_date" 
                           name="start_date" 
                           value="{{ $startDate }}"
                           min="{{ date('Y-m-d') }}"
                           class="rd-input">
                </div>

                <!-- Tanggal Selesai -->
                <div>
                    <label for="filter_end_date" class="rd-label">
                        Tgl Kembali
                    </label>
                    <input type="date" 
                           id="filter_end_date" 
                           name="end_date" 
                           value="{{ $endDate }}"
                           min="{{ date('Y-m-d') }}"
                           class="rd-input">
                </div>

                <!-- Kategori -->
                <div>
                    <label for="filter_category" class="rd-label">
                        Kategori
                    </label>
                    <select id="filter_category" name="category" class="rd-input bg-white">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string)$selectedCategory === (string)$category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Urutkan -->
                <div>
                    <label for="filter_sort" class="rd-label">
                        Urutkan
                    </label>
                    <select id="filter_sort" name="sort" class="rd-input bg-white">
                        <option value="price_asc" {{ $selectedSort === 'price_asc' ? 'selected' : '' }}>Harga: Termurah</option>
                        <option value="price_desc" {{ $selectedSort === 'price_desc' ? 'selected' : '' }}>Harga: Tertinggi</option>
                        <option value="latest" {{ $selectedSort === 'latest' ? 'selected' : '' }}>Tahun Terbaru</option>
                    </select>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                <span class="text-xs text-gray-500">
                    Menampilkan <strong class="text-gray-800">{{ $vehicles->total() }}</strong> armada tersedia
                    @if($startDate && $endDate)
                        pada <span class="text-gray-900 font-medium">({{ date('d M Y', strtotime($startDate)) }} - {{ date('d M Y', strtotime($endDate)) }})</span>
                    @endif
                </span>

                <div class="flex items-center gap-2">
                    @if($selectedCategory || $selectedTransmission || $startDate || $endDate || $selectedSort !== 'price_asc')
                        <a href="{{ route('vehicles.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-600 hover:text-red-600 hover:bg-gray-100 transition-colors">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit" class="px-5 py-2 rounded-full font-medium text-xs bg-black text-white hover:bg-gray-700 shadow-sm transition-all">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Vehicles Grid -->
    @if($vehicles->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-10">
            @foreach($vehicles as $vehicle)
                <x-vehicle-card :vehicle="$vehicle" />
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $vehicles->links() }}
        </div>
    @else
        <!-- Empty State -->
        <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center max-w-lg mx-auto">
            <div class="w-16 h-16 rounded-full bg-gray-50 text-gray-900 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-1">Tidak Ada Kendaraan Ditemukan</h3>
            <p class="text-xs text-gray-500 mb-6 leading-relaxed">
                Tidak ada kendaraan yang sesuai dengan kriteria filter atau tanggal yang Anda tentukan. Coba ubah rentang tanggal atau reset filter Anda.
            </p>
            <a href="{{ route('vehicles.index') }}" class="inline-flex items-center px-4 py-2 rounded-full text-xs font-medium bg-gray-900 text-white hover:bg-gray-800 transition-colors">
                Tampilkan Semua Armada
            </a>
        </div>
    @endif
</div>
@endsection
