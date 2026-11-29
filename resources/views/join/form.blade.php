@extends('join.layout')
@section('body')
    <h1>Find great secondhand furniture</h1>
    <p class="muted">Rich invited you{{ $invite->label ? ', '.$invite->label : '' }}. Tell Sparkhouse what you're looking for and where you live. It searches Craigslist near you every couple of hours, scores what it finds for quality, price and your style, and learns from what you swipe.</p>
    <ul class="muted">
        <li>About 30 minutes after you set up, you'll get an email with your first matches.</li>
        <li>Swipe right to keep, left to pass. It gets smarter as you go.</li>
    </ul>
    <div class="card">
        <form method="post" action="{{ url('/join/'.$invite->token) }}">
            @csrf
            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <label>Your name <input name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="name"></label>
            @error('name')<p class="err">{{ $message }}</p>@enderror
            <label>Email <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email"></label>
            @error('email')<p class="err">{{ $message }}</p>@enderror
            <label>Password <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Password again <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
            @error('password')<p class="err">{{ $message }}</p>@enderror
            <button type="submit">Create my account</button>
        </form>
    </div>
    <p class="muted">Already have an account? <a href="{{ url('/login') }}">Sign in</a></p>
@endsection
