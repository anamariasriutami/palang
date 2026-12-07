@extends('errors.layout')
@section('code', '403')
@section('title', 'Anda tidak punya akses ke halaman ini')
@section('body')
    <p>Halaman ini milik peran atau pengguna lain. Misalnya, dosen wali hanya bisa membuka data mahasiswa bimbingannya sendiri.</p>
    <p>Kalau menurut Anda ini keliru, hubungi admin akademik.</p>
@endsection
