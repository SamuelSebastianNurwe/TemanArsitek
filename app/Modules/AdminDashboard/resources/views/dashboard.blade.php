@extends('shared::layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan data platform')

@section('content')
  <div class="card">
    <x-empty-state title="Ringkasan dashboard segera hadir" icon="grid">
      Angka pengguna, arsitek, portofolio, dan antrean verifikasi akan tampil di sini.
      Sementara itu, tinjau arsitek yang menunggu lewat menu Kelola Arsitek.
    </x-empty-state>
  </div>
@endsection
