@extends('layouts.site')

@section('content')
    <section id="about">
        <h2>About</h2>
        <div class="prose">{!! \Illuminate\Support\Str::markdown((string) ($s['about'] ?? ''), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]) !!}</div>
    </section>

    <section id="experience">
        <h2>Experience</h2>
        @forelse ($experiences as $e)
            <article class="job">
                <p class="when">{{ $e->start_label }} to {{ $e->end_label ?: 'Present' }}</p>
                <div>
                    <h3>{{ $e->title }}</h3>
                    <p class="where">{{ $e->company }}@if ($e->location)
                            , {{ $e->location }}
                        @endif
                    </p>
                    @if (count($e->bullets))
                        <ul>
                            @foreach ($e->bullets as $b)
                                <li>{{ $b }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </article>
            @empty
                <p class="muted">Experience will appear here once it is added in the admin.</p>
            @endforelse
        </section>

        <section id="projects">
            <h2>Projects</h2>
            @forelse ($projects as $p)
                <article class="project">
                    <h3>
                        @if ($p->url)
                            <a href="{{ $p->url }}" rel="noopener">{{ $p->title }}</a>@else{{ $p->title }}
                        @endif
                    </h3>
                    <p>{{ $p->summary }}</p>
                    @if (count($p->tag_list))
                        <p class="tags">Built with {{ implode(', ', $p->tag_list) }}</p>
                    @endif
                    @if ($p->details)
                        <details>
                            <summary>Read more</summary>
                            <div class="prose">{!! \Illuminate\Support\Str::markdown($p->details, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
                        </details>
                    @endif
                </article>
            @empty
                <p class="muted">Projects will appear here once they are added in the admin.</p>
            @endforelse
        </section>

        <section id="skills">
            <h2>Skills</h2>
            <dl class="skills">
                @foreach ($skills as $category => $items)
                    <div>
                        <dt>{{ $category }}</dt>
                        <dd>{{ $items->pluck('name')->join(', ') }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section id="credentials">
            <h2>Certifications and education</h2>
            @foreach ($credentials as $c)
                <article class="cred">
                    <p class="when">{{ $c->date_label }}</p>
                    <div>
                        <h3>
                            @if ($c->url)
                                <a href="{{ $c->url }}" rel="noopener">{{ $c->title }}</a>@else{{ $c->title }}
                            @endif
                        </h3>
                        @if ($c->issuer)
                            <p class="where">{{ $c->issuer }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>

        @if ($posts->count())
            <section id="writing">
                <h2>Latest from the blog</h2>
                @foreach ($posts as $post)
                    <article class="post-item">
                        <p class="when">{{ $post->published_at->format('F j, Y') }}</p>
                        <div>
                            <h3><a
                                    href="{{ isset($publicPortfolio)
                                        ? route('portfolio.blog.show', [$publicPortfolio->slug, $post->slug])
                                        : route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                            </h3>
                            @if ($post->excerpt)
                                <p>{{ $post->excerpt }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
                <p><a href="{{ $portfolioBlogUrl ?? route('blog') }}">All posts</a></p>
            </section>
        @endif
    @endsection
