@extends('layouts.app')

@section('title', 'Peta Mitra Rental Mobil & Motor - Rendara')
@section('meta_description', 'Temukan lokasi mitra rental mobil dan motor terdekat di sekitarmu. Cek armada, jam operasional, dan booking online langsung dengan mudah.')

@section('splash', true)

@section('content')
    <h1 class="sr-only">Peta Mitra Rental</h1>
    <x-map.section :chips="$mapCategories" eager />
@endsection
