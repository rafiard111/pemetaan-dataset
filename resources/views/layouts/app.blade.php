
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kewenangan & Relasi OPD') - Satu Data OPD</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f6f9;
            color: #172033;
        }

        .app-header {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 16px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .app-brand {
            font-size: 20px;
            font-weight: 700;
            color: #164e70;
        }

        .app-nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .app-nav a {
            text-decoration: none;
            color: #164e70;
            background: #eaf2f7;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
        }

        .app-nav a:hover {
            background: #d7e8f2;
        }

        main {
            padding: 24px;
        }

        @media (max-width: 600px) {
            .app-header {
                padding: 14px;
            }

            main {
                padding: 12px;
            }
        }
    </style>
</head>
<body>

<header class="app-header">
    <div class="app-brand">
        Satu Data OPD
    </div>

    <nav class="app-nav">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <a href="{{ route('pemetaan.index') }}">Pemetaan Data</a>
        <a href="{{ route('kewenangan-opd.index') }}">
            Kewenangan & Relasi OPD
        </a>
    </nav>
</header>

<main>
    @yield('content')
</main>

</body>
</html>
