@extends('layouts.app')

@section('title', 'Katalog Armada Mobil - Rendara Rental Mobil')
@section('meta_description', 'Pilih dari berbagai pilihan mobil terawat: Avanza, Innova, Xpander, Brio, hingga Fortuner. Lepas kunci atau dengan sopir berpengalaman.')

@section('content')
<!-- Header Banner -->
<div class="bg-slate-900 text-white py-12 border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Armada Lengkap</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold mt-1">Katalog Rental Mobil</h1>
            <p class="text-sm text-slate-400 mt-2">
                Pilih unit kendaraan yang sesuai dengan kebutuhan perjalanan Anda. Cek ketersediaan berdasarkan tanggal sewa Anda.
            </p>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Filter Bar Card -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm mb-8">
        <form action="{{ route('vehicles.index') }}" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <!-- Tipe Kendaraan -->
                <div>
                    <label for="filter_type" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Tipe
                    </label>
                    <select id="filter_type" name="type" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800 bg-white">
                        <option value="all" {{ ($selectedType ?? 'all') === 'all' ? 'selected' : '' }}>Semua Tipe</option>
                        <option value="car" {{ ($selectedType ?? '') === 'car' ? 'selected' : '' }}>🚗 Mobil</option>
                        <option value="motorcycle" {{ ($selectedType ?? '') === 'motorcycle' ? 'selected' : '' }}>🛵 Motor</option>
                    </select>
                </div>

                <!-- Mitra Rental -->
                <div>
                    <label for="filter_partner" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Mitra Rental
                    </label>
                    <select id="filter_partner" name="partner" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800 bg-white">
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
                    <label for="filter_start_date" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Tgl Ambil
                    </label>
                    <input type="date" 
                           id="filter_start_date" 
                           name="start_date" 
                           value="{{ $startDate }}"
                           min="{{ date('Y-m-d') }}"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800">
                </div>

                <!-- Tanggal Selesai -->
                <div>
                    <label for="filter_end_date" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Tgl Kembali
                    </label>
                    <input type="date" 
                           id="filter_end_date" 
                           name="end_date" 
                           value="{{ $endDate }}"
                           min="{{ date('Y-m-d') }}"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800">
                </div>

                <!-- Kategori -->
                <div>
                    <label for="filter_category" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Kategori
                    </label>
                    <select id="filter_category" name="category" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800 bg-white">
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
                    <label for="filter_sort" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">
                        Urutkan
                    </label>
                    <select id="filter_sort" name="sort" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800 bg-white">
                        <option value="price_asc" {{ $selectedSort === 'price_asc' ? 'selected' : '' }}>Harga: Termurah</option>
                        <option value="price_desc" {{ $selectedSort === 'price_desc' ? 'selected' : '' }}>Harga: Tertinggi</option>
                        <option value="latest" {{ $selectedSort === 'latest' ? 'selected' : '' }}>Tahun Terbaru</option>
                    </select>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                <span class="text-xs text-slate-500">
                    Menampilkan <strong class="text-slate-800">{{ $vehicles->total() }}</strong> armada tersedia
                    @if($startDate && $endDate)
                        pada <span class="text-amber-700 font-medium">({{ date('d M Y', strtotime($startDate)) }} - {{ date('d M Y', strtotime($endDate)) }})</span>
                    @endif
                </span>

                <div class="flex items-center gap-2">
                    @if($selectedCategory || $selectedTransmission || $startDate || $endDate || $selectedSort !== 'price_asc')
                        <a href="{{ route('vehicles.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:text-rose-600 hover:bg-slate-100 transition-colors">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit" class="px-5 py-2 rounded-xl font-bold text-xs bg-amber-500 hover:bg-amber-400 text-slate-950 shadow-sm transition-all">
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
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center max-w-lg mx-auto">
            <div class="w-16 h-16 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-1">Tidak Ada Kendaraan Ditemukan</h3>
            <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                Tidak ada kendaraan yang sesuai dengan kriteria filter atau tanggal yang Anda tentukan. Coba ubah rentang tanggal atau reset filter Anda.
            </p>
            <a href="{{ route('vehicles.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white hover:bg-slate-800 transition-colors">
                Tampilkan Semua Armada
            </a>
        </div>
    @endif
</div>
@endsection
