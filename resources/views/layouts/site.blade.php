<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', ($s['site_name'] ?? 'My Portfolio') . ' | Portfolio')</title>
    <meta name="description" content="@yield('description', e($s['headline'] ?? ''))">
    <meta property="og:title" content="@yield('title', e($s['site_name'] ?? 'Portfolio'))">
    <meta property="og:description" content="@yield('description', e($s['headline'] ?? ''))">
    <meta property="og:type" content="website">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;1,8..60,400&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>

<body>
    <a class="skip" href="#main">Skip to content</a>

    <div class="shell">
        <header class="rail">
            <div class="rail-inner">

                <a class="name" href="{{ $portfolioHomeUrl ?? route('home') }}">
                    @foreach (explode(' ', $s['site_name'] ?? 'Your Name') as $word)
                        <span>{{ $word }}</span>
                    @endforeach
                </a>

                @if (!empty($s['headline']))
                    <p class="headline">{{ $s['headline'] }}</p>
                @endif

                @if (!empty($s['availability']))
                    <p class="avail">{{ $s['availability'] }}</p>
                @endif

                <nav aria-label="Sections">
                    <a href="{{ $portfolioHomeUrl ?? route('home') }}#about">About</a>
                    <a href="{{ $portfolioHomeUrl ?? route('home') }}#experience">Experience</a>
                    <a href="{{ $portfolioHomeUrl ?? route('home') }}#projects">Projects</a>
                    <a href="{{ $portfolioHomeUrl ?? route('home') }}#skills">Skills</a>
                    <a href="{{ $portfolioHomeUrl ?? route('home') }}#credentials">Certifications</a>
                    <a href="{{ $portfolioBlogUrl ?? route('blog') }}">Blog</a>
                </nav>

                <div class="actions">

                    @if ($hasResume ?? !isset($publicPortfolio) && is_file(public_path('uploads/resume.pdf')))
                        <a class="btn" href="{{ $portfolioResumeUrl ?? route('resume') }}">
                            Download resume (PDF)
                        </a>
                    @endif

                    @if (!empty($s['email']))
                        <a class="btn ghost" href="mailto:{{ $s['email'] }}">
                            Email me
                        </a>
                    @endif

                </div>

                <ul class="contact">

                    @if (!empty($s['location']))
                        <li>{{ $s['location'] }}</li>
                    @endif

                    @if (!empty($s['linkedin']))
                        <li><a href="{{ $s['linkedin'] }}" rel="me noopener">LinkedIn</a></li>
                    @endif

                    @if (!empty($s['github']))
                        <li><a href="{{ $s['github'] }}" rel="me noopener">GitHub</a></li>
                    @endif

                </ul>

            </div>
        </header>

        <main id="main">

            @yield('content')

            <footer class="foot">
                <p>&copy; {{ date('Y') }} {{ $s['site_name'] ?? '' }}</p>
            </footer>

        </main>
    </div>
</body>

</html>
