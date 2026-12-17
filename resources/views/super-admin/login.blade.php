@extends('super-admin.layout')

@section('title', 'Super Admin Login')

@section('content')
    <div style="max-width: 420px; margin: 70px auto;">
        <div class="card">
            <div class="card-header">
                <div>
                    <h1 style="margin:0; font-size:20px;">Super Admin Portal</h1>
                    <p style="margin:3px 0 0; font-size:13px; color:#64748b;">Sign in to onboard and manage tenant workspaces</p>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('super_admin.login.store') }}">
                    @csrf

                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            placeholder="superadmin@example.com"
                            class="form-control"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            placeholder="••••••••"
                            class="form-control"
                        >
                    </div>

                    <div class="form-group" style="display:flex; align-items:center; gap:8px;">
                        <input type="checkbox" id="remember" name="remember" value="1">
                        <label for="remember" style="font-size:13px; color:#475569; cursor:pointer;">Keep me signed in</label>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%; padding:10px;">
                        Sign In to Super Admin
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
