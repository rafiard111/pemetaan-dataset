
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Akun | Satu Data OPD</title>

    <style>
        :root {
            --navy: #102b50;
            --blue: #1769aa;
            --gold: #d6ad55;
            --ink: #172b45;
            --muted: #718096;
            --line: #dce5ef;
            --page: #f2f6fb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            color: var(--ink);
            background: var(--page);
        }

        .register-shell {
            width: min(100%, 1050px);
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 24px 70px rgba(16,43,80,.13);
        }

        .brand-panel {
            padding: 48px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #fff;
            background:
                linear-gradient(
                    90deg,
                    rgba(10,30,56,.85),
                    rgba(10,30,56,.48)
                ),
                url('{{ asset('images/ilustrasi-login.jpeg') }}')
                center / cover no-repeat;
        }

        .eyebrow {
            display: inline-block;
            width: fit-content;
            margin-bottom: 18px;
            padding: 7px 11px;
            border-radius: 7px;
            background: rgba(10,30,56,.55);
            color: #f3d27e;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
        }

        .brand-panel h1 {
            margin: 0 0 20px;
            font-size: clamp(28px, 4vw, 40px);
            line-height: 1.15;
        }

        .gold-line {
            width: 58px;
            height: 4px;
            margin: 25px 0;
            border-radius: 99px;
            background: var(--gold);
        }

        .brand-panel p {
            max-width: 400px;
            margin: 0;
            padding: 14px 16px;
            border-left: 4px solid var(--gold);
            border-radius: 0 10px 10px 0;
            background: rgba(10,30,56,.48);
            font-size: 13px;
            line-height: 1.8;
        }

        .brand-footer {
            margin-top: 35px;
            font-size: 11px;
            line-height: 1.7;
            color: rgba(255,255,255,.9);
        }

        .form-panel {
            padding: 45px clamp(25px, 4vw, 52px);
        }

        .mini-label {
            margin-bottom: 10px;
            color: var(--blue);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        h2 {
            margin: 0 0 10px;
            color: var(--navy);
            font-size: 28px;
        }

        .subtitle {
            margin: 0 0 25px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
        }

        .alert {
            margin-bottom: 18px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 12px;
            line-height: 1.6;
        }

        .alert-error {
            color: #9b2632;
            background: #fff0f1;
            border: 1px solid #ffd4d8;
        }

        .alert-success {
            color: #17633c;
            background: #edfbf3;
            border: 1px solid #c8efd8;
        }

        .field {
            margin-bottom: 17px;
        }

        .field label {
            display: block;
            margin-bottom: 8px;
            color: #30445e;
            font-size: 12px;
            font-weight: 700;
        }

        .field input {
            width: 100%;
            height: 49px;
            padding: 0 15px;
            border: 1px solid var(--line);
            border-radius: 12px;
            outline: none;
            background: #fbfdff;
            color: var(--ink);
            font-size: 13px;
        }

        .field input:focus {
            border-color: #5b9bd0;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(23,105,170,.10);
        }

        .field input::placeholder {
            color: #a5b1c0;
        }

        .submit-btn {
            width: 100%;
            min-height: 50px;
            margin-top: 5px;
            border: 0;
            border-radius: 999px;
            color: #fff;
            background: linear-gradient(100deg, #1769aa, #104d86);
            box-shadow: 0 9px 20px rgba(23,105,170,.20);
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: .2s ease;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.06);
        }

        .login-link {
            margin-top: 22px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
        }

        .login-link a {
            color: var(--blue);
            font-weight: 800;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .security-note {
            margin-top: 24px;
            color: #8290a2;
            font-size: 10px;
            line-height: 1.7;
        }

        @media (max-width: 760px) {
            body {
                padding: 12px;
            }

            .register-shell {
                max-width: 520px;
                grid-template-columns: 1fr;
                border-radius: 20px;
            }

            .brand-panel {
                padding: 28px;
            }

            .brand-panel h1 {
                font-size: 27px;
            }

            .brand-footer {
                display: none;
            }

            .form-panel {
                padding: 32px 26px;
            }

            h2 {
                font-size: 25px;
            }
        }
    </style>
</head>
<body>
    <main class="register-shell">
        <section class="brand-panel">
            <div>
                <div class="eyebrow">Platform Data Pemerintahan</div>

                <h1>Satu Data<br>Organisasi Perangkat Daerah</h1>

                <div class="gold-line"></div>

                <p>
                    Sistem pengelolaan, klasifikasi, pemetaan, dan analisis
                    dataset untuk mendukung tata kelola data antar-OPD.
                </p>
            </div>

            <div class="brand-footer">
                Sistem Informasi Pemetaan Dataset OPD<br>
                Akses terbatas untuk pengguna yang berwenang.
            </div>
        </section>

        <section class="form-panel">
            <div class="mini-label">Registrasi Pengguna</div>
            <h2>Buat Akun Baru</h2>

            <p class="subtitle">
                Lengkapi data berikut untuk membuat akun Satu Data OPD.
            </p>

            @if (session('status'))
                <div class="alert alert-success">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}">
                @csrf

                <div class="field">
                    <label for="name">Nama Lengkap</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Masukkan nama lengkap"
                        autocomplete="name"
                        maxlength="255"
                        required
                        autofocus
                    >
                </div>

                <div class="field">
                    <label for="email">Alamat Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@instansi.go.id"
                        autocomplete="email"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password_confirmation">
                        Konfirmasi Password
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        placeholder="Ulangi password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button class="submit-btn" type="submit">
                    Daftar Akun
                </button>
            </form>

            <div class="login-link">
                Sudah punya akun?
                <a href="{{ route('login') }}">Masuk di sini</a>
            </div>

            <div class="security-note">
                Password akan disimpan dalam bentuk terenkripsi.
                Jangan gunakan password yang mudah ditebak.
            </div>
        </section>
    </main>
</body>
</html>
