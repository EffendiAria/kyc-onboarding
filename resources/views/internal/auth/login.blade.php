@extends('layouts.internal')

@section('title', 'Staff Login')

@section('content')
    <div class="card auth-card">
        <h1>Staff Login</h1>
        <form method="POST" action="{{ route('internal.login.attempt') }}">
            @csrf
            <label>Email</label>
            <input type="email" name="email" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <div class="actions">
                <span></span>
                <button type="submit">Log in</button>
            </div>
        </form>
    </div>
@endsection
