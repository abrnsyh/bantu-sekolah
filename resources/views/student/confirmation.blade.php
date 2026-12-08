@extends('student.layout')

@section('title', 'Pendaftaran Berhasil')

@section('content')
    <h1>Pendaftaran Berhasil</h1>

    <p class="meta">Nomor aplikasi: <strong>#{{ $application->getKey() }}</strong></p>
    <p class="meta">Status: <strong>{{ $application->status->value }}</strong></p>

    <p>Catat nomor aplikasi ini.</p>
@endsection
