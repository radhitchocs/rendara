@extends('layouts.app')

@section('title', 'Rendara - Cari, Pilih, Sewa Mobil & Motor di Sekitarmu')
@section('meta_description', 'Cari dan jelajahi mitra rental mobil dan motor terdekat lewat peta interaktif. Harga transparan, transfer langsung ke mitra, booking online mudah.')
@section('bare', true)
@section('splash', true)

@section('content')
    <div class="w-full text-black bg-white min-h-screen">
        <x-landing.hero />
        <x-landing.about />
        <x-map.section :chips="$mapCategories" />
        <x-landing.partner-list :partners="$featuredPartners" />
        <x-landing.faq />
    </div>
@endsection
