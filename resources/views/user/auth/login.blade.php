<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — School Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f0f4f8;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-wrapper {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* Left panel */
        .login-brand {
            flex: 1;
            background: linear-gradient(135deg, #1e3a5f 0%, #2d6a9f 60%, #10b981 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 40px;
            color: #fff;
        }
        .login-brand .brand-icon {
            width: 80px; height: 80px;
            background: rgba(255,255,255,.15);
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem;
            margin-bottom: 24px;
            border: 2px solid rgba(255,255,255,.25);
        }
        .login-brand h1 { font-size: 1.8rem; font-weight: 700; margin-bottom: 8px; }
        .login-brand p  { font-size: .95rem; opacity: .8; text-align: center; max-width: 320px; margin-bottom: 40px; }

        .feature-list { list-style: none; padding: 0; margin: 0; width: 100%; max-width: 320px; }
        .feature-list li {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,.1);
            font-size: .88rem; opacity: .9;
        }
        .feature-list li:last-child { border-bottom: none; }
        .feature-list li i { font-size: 1.1rem; opacity: .8; flex-shrink: 0; }

        /* Right panel */
        .login-form-panel {
            width: 460px;
            min-width: 460px;
            background: #fff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 50px 48px;
            box-shadow: -4px 0 24px rgba(0,0,0,.06);
        }

        .login-form-panel .form-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .login-form-panel .form-subtitle {
            font-size: .88rem;
            color: #64748b;
            margin-bottom: 32px;
        }

        .form-floating > label { color: #64748b; font-size: .88rem; }
        .form-control {
            border-radius: 10px;
            border: 1.5px solid #e2e8f0;
            padding: .75rem 1rem;
            font-size: .92rem;
            transition: border-color .15s;
        }
        .form-control:focus {
            border-color: #2d6a9f;
            box-shadow: 0 0 0 3px rgba(45,106,159,.1);
        }
        .form-control.is-invalid { border-color: #dc3545; }

        .password-toggle {
            position: absolute;
            right: 14px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none;
            color: #94a3b8; cursor: pointer; font-size: 1rem;
            z-index: 5;
        }
        .password-toggle:hover { color: #2d6a9f; }

        .btn-login {
            width: 100%;
            padding: .75rem;
            border-radius: 10px;
            font-size: .95rem;
            font-weight: 600;
            background: linear-gradient(135deg, #1e3a5f, #2d6a9f);
            border: none;
            color: #fff;
            transition: all .2s;
            margin-top: 8px;
        }
        .btn-login:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(45,106,159,.35); }
        .btn-login:disabled { opacity: .7; transform: none; }

        .role-badges {
            display: flex; flex-wrap: wrap; gap: 6px;
            justify-content: center; margin-top: 28px;
        }
        .role-badge {
            font-size: .72rem; padding: 3px 10px;
            border-radius: 20px; border: 1px solid #e2e8f0;
            color: #64748b; background: #f8fafc;
        }

        .forgot-link { font-size: .82rem; color: #2d6a9f; text-decoration: none; }
        .forgot-link:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .login-brand { display: none; }
            .login-form-panel { width: 100%; min-width: unset; padding: 40px 24px; box-shadow: none; }
            .login-wrapper { justify-content: center; }
        }
    </style>
</head>
<body>
<div class="login-wrapper">

    {{-- ── Left brand panel ── --}}
    <div class="login-brand">
        <div class="brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
        <h1>School Management</h1>
        <p>Your all-in-one platform for managing students, teachers, fees, attendance and more.</p>
        <ul class="feature-list">
            <li><i class="bi bi-people-fill"></i> Student & Teacher Management</li>
            <li><i class="bi bi-calendar-check-fill"></i> Attendance Tracking</li>
            <li><i class="bi bi-receipt"></i> Fee & Payment System</li>
            <li><i class="bi bi-graph-up"></i> Exam Results & Reports</li>
            <li><i class="bi bi-stars"></i> AI School Assistant</li>
        </ul>
    </div>

    {{-- ── Right form panel ── --}}
    <div class="login-form-panel">
        <div class="text-center mb-1">
            <i class="bi bi-shield-lock-fill" style="font-size:2.2rem; color:#2d6a9f;"></i>
        </div>
        <div class="form-title text-center mt-2">Welcome Back</div>
        <div class="form-subtitle text-center">Sign in to your account</div>

        {{-- Alerts --}}
        @if($errors->any())
        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3 rounded-3 w-100" style="font-size:.85rem;">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <span>{{ $errors->first() }}</span>
        </div>
        @endif

        @if(session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mb-3 rounded-3 w-100" style="font-size:.85rem;">
            <i class="bi bi-check-circle-fill flex-shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 mb-3 rounded-3 w-100" style="font-size:.85rem;">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        {{-- Login form --}}
        <form method="POST" action="{{ route('login.store') }}" class="w-100" id="loginForm">
            @csrf

            <div class="mb-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0" style="border-radius:10px 0 0 10px;">
                        <i class="bi bi-envelope text-muted"></i>
                    </span>
                    <input
                        type="email"
                        name="email"
                        class="form-control border-start-0 @error('email') is-invalid @enderror"
                        style="border-radius:0 10px 10px 0;"
                        placeholder="your@email.com"
                        value="{{ old('email') }}"
                        required
                        autofocus
                    >
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label small fw-semibold text-secondary mb-0">Password</label>
                    <a href="{{ route('password.request') }}" class="forgot-link">Forgot password?</a>
                </div>
                <div class="input-group position-relative">
                    <span class="input-group-text bg-light border-end-0" style="border-radius:10px 0 0 10px;">
                        <i class="bi bi-lock text-muted"></i>
                    </span>
                    <input
                        type="password"
                        name="password"
                        id="passwordInput"
                        class="form-control border-start-0 pe-5 @error('password') is-invalid @enderror"
                        style="border-radius:0 10px 10px 0;"
                        placeholder="••••••••"
                        required
                    >
                    <button type="button" class="password-toggle" onclick="togglePassword()" tabindex="-1">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small text-secondary" for="remember">Remember me</label>
                </div>
            </div>

            <button type="submit" class="btn-login" id="loginBtn">
                <span id="loginBtnText"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In</span>
                <span id="loginBtnSpinner" class="d-none">
                    <span class="spinner-border spinner-border-sm me-2"></span>Signing in…
                </span>
            </button>
        </form>

        <div class="role-badges mt-4">
            <span class="role-badge"><i class="bi bi-person-gear me-1"></i>Admin</span>
            <span class="role-badge"><i class="bi bi-person-badge me-1"></i>Principal</span>
            <span class="role-badge"><i class="bi bi-person-workspace me-1"></i>Teacher</span>
            <span class="role-badge"><i class="bi bi-person-lines-fill me-1"></i>Staff</span>
            <span class="role-badge"><i class="bi bi-people me-1"></i>Parent</span>
            <span class="role-badge"><i class="bi bi-mortarboard me-1"></i>Student</span>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassword() {
    const input = document.getElementById('passwordInput');
    const icon  = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    document.getElementById('loginBtnText').classList.add('d-none');
    document.getElementById('loginBtnSpinner').classList.remove('d-none');
    btn.disabled = true;
});
</script>
</body>
</html>
