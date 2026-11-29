<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-lap PPLG</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @stack('css')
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

        .mobile-topbar {
            display: none;
        }

        @media (max-width: 991.98px) {
            .mobile-topbar {
                display: flex;
            }

            .app-sidebar {
                transform: translateX(-100%);
                transition: transform 0.2s ease;
            }

            .app-sidebar.show {
                transform: translateX(0);
            }

            .sidebar-backdrop {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, 0.4);
                z-index: 999;
            }

            .sidebar-backdrop.show {
                display: block;
            }

            .content-wrapper {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
    @stack('style')
</head>

<body>

    <!-- Topbar mobile -->
    <div class="mobile-topbar align-items-center justify-content-between px-3 py-2 bg-white border-bottom"
        style="position: sticky; top: 0; z-index: 998;">
        <button type="button" class="btn btn-light btn-sm" id="sidebarToggle" aria-label="Buka menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="6" x2="21" y2="6" />
                <line x1="3" y1="12" x2="21" y2="12" />
                <line x1="3" y1="18" x2="21" y2="18" />
            </svg>
        </button>
        <span class="fw-bold text-primary">E-lap PPLG</span>
    </div>

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-wrapper">
        <!-- Panggil Sidebar -->
        @include('components.sidebar')

        <!-- Area Konten Utama -->
        <div class="content-wrapper">
            <div class="container-fluid pt-3 px-3">
                @include('components.alerts')
            </div>
            @yield('content')
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            function closeSidebar() {
                sidebar?.classList.remove('show');
                backdrop?.classList.remove('show');
            }

            toggle?.addEventListener('click', function () {
                sidebar?.classList.toggle('show');
                backdrop?.classList.toggle('show');
            });

            backdrop?.addEventListener('click', closeSidebar);

            sidebar?.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.innerWidth < 992) closeSidebar();
                });
            });
        });
    </script>

    @stack('script')
</body>

</html>