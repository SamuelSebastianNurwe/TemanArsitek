@extends('shared::layouts.admin')

@section('title', 'Moderasi Portofolio')
@section('page_title', 'Moderasi Portofolio')
@section('page_subtitle', 'Setujui atau tolak portofolio arsitek')

@section('content')
  <div class="card">
    <x-empty-state title="Moderasi portofolio segera hadir" icon="image">
      Portofolio yang diajukan arsitek akan muncul di sini untuk ditinjau.
    </x-empty-state>
  </div>
@endsection
