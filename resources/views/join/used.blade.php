@extends('join.layout')
@section('body')
    <h1>This invite was already used</h1>
    <p class="muted">Each invite link makes one account. If it's yours, <a href="{{ url('/login') }}">sign in</a>. Otherwise ask Rich for a new link.</p>
@endsection
