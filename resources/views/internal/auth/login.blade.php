@extends('layouts.internal')

@section('title', 'Staff Login')

@section('content')
    <div class="card" style="max-width:360px; margin: 40px auto;">
        <h1 style="font-size:18px;">Staff Login</h1>
        <form method="POST" action="{{ route('internal.login.attempt') }}">
            @csrf
            <label>Email</label>
            <input type="email" name="email" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <button type="submit">Log in</button>
        </form>
    </div>
@endsection
