<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: #eef4ff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: #0f172a;
        }

        .login-shell {
            width: 100%;
            max-width: 900px;
            min-height: 520px;
            display: grid;
            grid-template-columns: 0.95fr 1.05fr;
            background: #fff;
            border: 1px solid #dbeafe;
            border-radius: 28px;
            overflow: hidden;
        }

        .login-side {
            background: #1d4ed8;
            color: #fff;
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .login-side .mark {
            width: 210px;
            height: 68px;
            border-radius: 18px;
            padding: 8px 12px;
            object-fit: contain;
        }

        .login-side h1 {
            font-size: 34px;
            line-height: 1.1;
            font-weight: 800;
            margin: 0 0 16px;
        }

        .login-side p {
            color: rgba(255,255,255,0.74);
            margin: 0;
            max-width: 300px;
        }

        .login-card {
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-brand {
            margin-bottom: 32px;
        }

        .login-brand .icon {
            width: 210px;
            height: 68px;
            object-fit: contain;
            margin-bottom: 16px;
        }

        .login-brand .icon i {
            font-size: 24px;
            color: #2563eb;
        }

        .login-brand h4 {
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }

        .login-brand small {
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-label {
            font-weight: 600;
            font-size: 13px;
            color: #475569;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            border: 1px solid #e2e8f0;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
        }

        .btn-login {
            background-color: #2563eb;
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 13px;
            font-weight: 700;
            font-size: 15px;
            width: 100%;
        }

        .btn-login:hover {
            background-color: #1d4ed8;
        }

        @media (max-width: 768px) {
            .login-shell {
                display: block;
                min-height: auto;
            }

            .login-side {
                display: none;
            }

            .login-card {
                padding: 32px;
            }
        }
    </style>
</head>
<body>
    <div class="login-shell">
        <aside class="login-side">
            <img src="{{ asset('logo.png') }}" alt="FormBuilder" class="mark">
            <div>
                <h1>Manage your form platform.</h1>
                <p>Secure access for administration, accounts, form types and simple field templates.</p>
            </div>
            <small class="text-white-50">FormBuilder Administration</small>
        </aside>

        <main class="login-card">
            <div class="login-brand">
                <img src="{{ asset('logo.png') }}" alt="FormBuilder" class="icon">
                <h4>Welcome back</h4>
                <small>Super Admin Access</small>
            </div>

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    {{ $errors->first() }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <form action="{{ route('dashboard.login') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-envelope text-muted"></i>
                        </span>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control border-start-0 @error('email') is-invalid @enderror"
                            placeholder="admin@example.com"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-lock text-muted"></i>
                        </span>
                        <input
                            type="password"
                            name="password"
                            class="form-control border-start-0 @error('password') is-invalid @enderror"
                            placeholder="Password"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </button>
            </form>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
