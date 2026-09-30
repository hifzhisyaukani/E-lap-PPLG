<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-lap PPLG</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            height: 100%;
            background-color: #F8FAFC;
        }

        /* Layout pembungkus utama */
        .app-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Area konten di sebelah kanan sidebar */
        .content-wrapper {
            flex-grow: 1;
            margin-left: 260px;
            /* Lebar yang sama dengan sidebar */
            width: calc(100% - 260px);
            min-height: 100vh;
            box-sizing: border-box;
        }
    </style>
    @stack('style')
</head>

<body>

    <div class="app-wrapper">
        <!-- Panggil Sidebar -->
        @include('components.sidebar')

        <!-- Area Konten Utama -->
        <div class="content-wrapper">
            @yield('content')
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @stack('script')
</body>

</html>