<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Management') — Rajesh Jewellery</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --rj-bg: #FAF7F2;
            --rj-surface: #FFFFFF;
            --rj-maroon: #3A1424;
            --rj-maroon-dark: #250B16;
            --rj-gold: #B68D3E;
            --rj-gold-hover: #9A7228;
            --rj-gold-soft: #F6EFE0;
            --rj-border: #E7DEC8;
            --rj-ink: #241C20;
            --rj-muted: #6E6267;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--rj-bg);
            color: var(--rj-ink);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            overflow-x: hidden;
        }

        .font-brand {
            font-family: 'Cormorant Garamond', Georgia, serif;
            letter-spacing: 0.03em;
        }

        /* Shell */
        .rj-shell {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .rj-sidebar {
            width: 264px;
            flex-shrink: 0;
            background: linear-gradient(180deg, var(--rj-maroon) 0%, var(--rj-maroon-dark) 100%);
            color: #F8F3E8;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 1040;
            transition: transform 0.25s ease;
            border-right: 1px solid rgba(214, 179, 106, 0.22);
        }

        .rj-brand {
            padding: 1.4rem 1.35rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .rj-brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(182, 141, 62, 0.18);
            border: 1px solid rgba(219, 185, 114, 0.55);
            color: #E7C882;
            display: grid;
            place-items: center;
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .rj-nav {
            padding: 1rem 0.85rem;
            flex: 1;
        }

        .rj-nav-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: rgba(248, 243, 232, 0.55);
            padding: 0 0.7rem 0.55rem;
            font-weight: 600;
        }

        .rj-nav-link {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.72rem 0.85rem;
            border-radius: 10px;
            color: rgba(248, 243, 232, 0.85);
            text-decoration: none;
            font-size: 0.92rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
            transition: background 0.18s ease, color 0.18s ease;
        }

        .rj-nav-link:hover,
        .rj-nav-link.active {
            background: rgba(182, 141, 62, 0.2);
            color: #F6DFAA;
            border: 1px solid rgba(219, 185, 114, 0.35);
        }

        .rj-sidebar-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.78rem;
            color: rgba(248, 243, 232, 0.65);
        }

        /* Main area */
        .rj-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .rj-topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            background: rgba(250, 247, 242, 0.92);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--rj-border);
            padding: 0.85rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .rj-content {
            padding: 1.5rem;
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            flex: 1;
        }

        /* Cards & Buttons */
        .rj-card {
            background: var(--rj-surface);
            border: 1px solid var(--rj-border);
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(58, 20, 36, 0.04);
        }

        .rj-btn-gold {
            background: linear-gradient(135deg, var(--rj-gold) 0%, var(--rj-gold-hover) 100%);
            color: #FFFFFF;
            border: none;
            font-weight: 600;
            border-radius: 10px;
            padding: 0.58rem 1.1rem;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .rj-btn-gold:hover {
            color: #FFFFFF;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(154, 114, 40, 0.28);
        }

        .rj-btn-outline {
            background: transparent;
            color: var(--rj-maroon);
            border: 1px solid var(--rj-border);
            font-weight: 500;
            border-radius: 10px;
            padding: 0.55rem 1rem;
        }

        .rj-btn-outline:hover {
            background: var(--rj-gold-soft);
            color: var(--rj-maroon);
            border-color: var(--rj-gold);
        }

        .rj-badge-active {
            background: #E9F6EE;
            color: #166534;
            border: 1px solid #BBF7D0;
        }

        .rj-badge-inactive {
            background: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        .rj-badge-verified {
            background: var(--rj-gold-soft);
            color: #7C5819;
            border: 1px solid #E5CE9B;
        }

        .rj-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(20, 8, 14, 0.55);
            z-index: 1035;
        }

        .rj-backdrop.show {
            display: block;
        }

        @media (max-width: 991.98px) {
            .rj-sidebar {
                position: fixed;
                left: 0;
                transform: translateX(-100%);
            }
            .rj-sidebar.open {
                transform: translateX(0);
            }
            .rj-topbar,
            .rj-content {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="rj-shell">
    <div class="rj-backdrop" id="rjBackdrop"></div>

    <aside class="rj-sidebar" id="rjSidebar">
        <div class="rj-brand d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <div class="rj-brand-mark">R</div>
                <div>
                    <div class="font-brand fw-bold fs-5 lh-1 text-white">Rajesh Jewellery</div>
                    <!-- <div class="small" style="color: #E7C882; font-size: 0.72rem;">SuperAdmin Suite</div> -->
                </div>
            </div>
            <button type="button" class="btn btn-sm text-white d-lg-none" id="rjCloseSidebar" aria-label="Close menu">&times;</button>
        </div>

        <nav class="rj-nav">
            <div class="rj-nav-label">Administration</div>
            <a href="{{ route('superadmin.admins.index') }}"
               class="rj-nav-link {{ request()->routeIs('superadmin.admins.index') ? 'active' : '' }}">
                <span>Admins Directory</span>
            </a>
            <!-- <a href="{{ route('superadmin.admins.create') }}"
               class="rj-nav-link {{ request()->routeIs('superadmin.admins.create') ? 'active' : '' }}">
                <span>Add New Admin</span>
            </a> -->
        </nav>

        <div class="rj-sidebar-footer">
            <!-- <div>Heritage Control Console</div> -->
            <div class="text-truncate mt-1">
                {{ Auth::guard('superadmin')->user()->email ?? 'SuperAdmin' }}
            </div>
        </div>
    </aside>

    <div class="rj-main">
        <header class="rj-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn rj-btn-outline d-lg-none py-1 px-2" id="rjOpenSidebar" aria-label="Open menu">
                    &#9776;
                </button>
                <div class="text-truncate">
                    <span class="small text-uppercase fw-semibold" style="color: var(--rj-gold); letter-spacing: 0.08em;">
                        Rajesh Jewellery
                    </span>
                    <h1 class="font-brand fw-bold mb-0 fs-4 lh-sm">@yield('page_title', 'Admins')</h1>
                </div>
            </div>

            @auth('superadmin')
                <div class="d-flex align-items-center gap-2 gap-sm-3 flex-shrink-0">
                    <span class="d-none d-md-inline small fw-medium text-truncate" style="max-width: 190px; color: var(--rj-muted);">
                        {{ Auth::guard('superadmin')->user()->name ?? Auth::guard('superadmin')->user()->email }}
                    </span>
                    <form action="{{ route('superadmin.logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm rj-btn-outline">Logout</button>
                    </form>
                </div>
            @endauth
        </header>

        <main class="rj-content">
            @if (session('success'))
                <div class="alert alert-dismissible fade show rj-card px-3 py-2 mb-3 d-flex align-items-center justify-content-between"
                     style="border-left: 4px solid #15803D; background: #F0FDF4; color: #14532D;" role="alert">
                    <span class="small fw-medium">{{ session('success') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-dismissible fade show rj-card px-3 py-2 mb-3"
                     style="border-left: 4px solid #B91C1C; background: #FEF2F2; color: #7F1D1D;" role="alert">
                    <ul class="mb-0 small ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (() => {
        const sidebar = document.getElementById('rjSidebar');
        const backdrop = document.getElementById('rjBackdrop');
        const openBtn = document.getElementById('rjOpenSidebar');
        const closeBtn = document.getElementById('rjCloseSidebar');

        const toggle = (open) => {
            sidebar.classList.toggle('open', open);
            backdrop.classList.toggle('show', open);
        };

        openBtn?.addEventListener('click', () => toggle(true));
        closeBtn?.addEventListener('click', () => toggle(false));
        backdrop?.addEventListener('click', () => toggle(false));
    })();
</script>
@stack('scripts')
</body>
</html>