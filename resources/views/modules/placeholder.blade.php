@extends('layouts.app')

@section('title', $title . ' | OpsDock')

@section('content')
<div class="ys-card">
    <span class="ys-eyebrow">SPRINT SONRAKİ MODÜL</span>
    <h1 class="ys-page-title">{{ $title }}</h1>
    <p class="text-secondary">Bu modül, OpsDock Enterprise yol haritasındaki sonraki sprintlerde aktif hale getirilecektir.</p>
    <a href="{{ route('dashboard') }}" class="btn btn-primary">Dashboard'a Dön</a>
</div>
@endsection
