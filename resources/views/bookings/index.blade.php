@extends('layouts.crm')

@section('title', 'Bookings')

@section('content')
    <x-bookings.index-header
        :current-project="$currentProject"
        :booking-count="$bookings->total()"
        :can-create="auth()->user()->hasPermission('bookings.create')"
    />

    <x-bookings.index-table :bookings="$bookings" />
@endsection
