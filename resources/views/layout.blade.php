<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mundiatheque') · Mundiapolis</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}">
    <link rel="stylesheet" href="{{ asset('library.css') }}">
    <script src="{{ asset('app.js') }}" defer></script>
</head>

<body>
    <a class="skip" href="#content">Aller au contenu</a>
    <header><a class="brand" href="{{ route('home') }}"><span class="brand-icon"><svg viewBox="0 0 24 24" width="30"
                    height="30" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"
                    aria-hidden="true">
                    <path
                        d="M12 5.5C8.8 3.7 5.5 3.7 2 5v15c3.5-1.3 6.8-1.3 10 .5 3.2-1.8 6.5-1.8 10-.5V5c-3.5-1.3-6.8-1.3-10 .5Z" />
                    <path d="M12 5.5v15M5 8h4M5 11h4M15 8h4M15 11h4" />
                </svg></span><span>Mundiatheque<small>Mundiapolis University Library</small></span></a>
        @guest
            <a class="guest-link" href="{{ request()->routeIs('login') ? route('register') : route('login') }}">
                {{ request()->routeIs('login') ? 'Créer un compte' : 'Connexion' }} <span aria-hidden="true">↗</span>
            </a>
        @endguest
        @auth<button
                class="menu-toggle secondary" aria-expanded="false" aria-controls="main-nav">Menu</button>
            <nav id="main-nav" aria-label="Navigation principale">
                @foreach (['books.index' => 'Catalogue', 'loans.index' => 'Mes emprunts', 'reservations.index' => 'Réservations', 'rooms.index' => 'Salles', 'activities.index' => 'Activités'] as $route => $label)
                    <a class="{{ request()->routeIs($route) ? 'selected' : '' }}"
                        @if(request()->routeIs($route)) aria-current="page" @endif href="{{ route($route) }}" >{{ $label }}</a>
                    @endforeach @if (auth()->user()->isAdmin())
                        <a class="{{ request()->routeIs('admin.*') ? 'selected' : '' }}"
                            href="{{ route('admin.dashboard') }}">Administration</a>
                    @endif
            </nav>
            <div class="account"><a href="{{ route('notifications') }}">Notifications @if ($unread = auth()->user()->unreadNotifications()->count())
                        <span class="count">{{ $unread }}</span>
                    @endif
                </a>
                <a href="{{ route('profile') }}">{{ auth()->user()->first_name }}</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-button">Déconnexion</button>
                </form>
        </div>@endauth
    </header>
    @auth @if (auth()->user()->isAdmin())
        <nav class="subnav" aria-label="Administration"><a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Tableau de bord</a><a
                href="{{ route('admin.books.index') }}">Gestion des livres</a><a
                href="{{ route('admin.loans') }}">Emprunts et retours</a><a
                href="{{ route('admin.rooms.reservations') }}">Planning des salles</a><a
                href="{{ route('admin.members') }}">Membres</a><a href="{{ route('activities.index') }}" @if(request()->routeIs('activities.index')) aria-current="page" @endif>Événements et
                votes</a></nav>
    @endif @endauth
    <main id="content">
        @if (session('success'))
            <div role="status" class="alert success">{{ session('success') }}</div>
            @endif @if ($errors->any())
                <div class="alert error" role="alert"><strong>Veuillez vérifier les informations.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif @yield('content')
    </main>
    <footer><span>© {{ date('Y') }} Mundiapolis University Library</span><button class="theme-toggle"
            aria-label="Changer de thème">Mode sombre</button></footer>
</body>

</html>
