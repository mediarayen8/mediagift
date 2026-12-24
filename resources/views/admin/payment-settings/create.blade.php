@extends('layouts.admin')

@section('title', 'Metode Pembayaran Baru')
@section('header_title', 'Metode Pembayaran Baru')

@section('header_actions')
    <a href="{{ route('admin.payment-settings.index') }}" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 md:px-4 py-2 rounded-xl transition">← Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.payment-settings.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.payment-settings._form', ['isEdit' => false, 's' => null])
    </form>
@endsection