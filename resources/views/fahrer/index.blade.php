@extends('layouts.app')

@section('titel', 'Container')

@section('inhalt')
    <div>
        <h1>Hallo {{ auth()->user()->name }}</h1>
        <p class="untertitel">Fahrer-Bereich</p>
    </div>

    <section class="karte">
        <h2>Container-Bereich folgt</h2>
        <p style="margin:0">Hier kannst du bald Container belegen, Fotos machen und leere Container freigeben.</p>
    </section>
@endsection
