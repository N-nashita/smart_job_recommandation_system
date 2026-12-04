<div class="mo-sheet">
    <header class="mo-banner">
        <div class="mo-banner-copy">
            <h1 class="mo-name">{{ $c->name }}</h1>
        </div>
    </header>

    <div class="mo-layout">
        <aside class="mo-sidebar">
            <div class="mo-avatar">
                <img
                    src="{{ $c->photo_url ?: '/images/default-avatar-modern.svg' }}"
                    alt="{{ $c->photo_url ? 'Profile photo' : 'Default profile avatar' }}"
                    onerror="this.onerror=null;this.src='/images/default-avatar-modern.svg'">
            </div>

            <section class="mo-side-sec">
                <h2 class="mo-side-title">Contact</h2>
                <ul class="mo-contact-list">
                    @if ($c->phone)<li><b>Phone</b><span>{{ $c->phone }}</span></li>@endif
                    @if ($c->email)<li><b>Email</b><span>{{ $c->email }}</span></li>@endif
                    @if ($c->location)<li><b>Location</b><span>{{ $c->location }}</span></li>@endif
                    @foreach ($links as $label => $url)
                        <li><b>{{ $label }}</b><a href="{{ $url }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', $url) }}</a></li>
                    @endforeach
                </ul>
            </section>

            @if (count($skills))
                <section class="mo-side-sec">
                    <h2 class="mo-side-title">Skills</h2>
                    <ul class="mo-list">
                        @foreach ($skills as $skill)<li>{{ $skill }}</li>@endforeach
                    </ul>
                </section>
            @endif

            @if ($c->languages)
                <section class="mo-side-sec">
                    <h2 class="mo-side-title">Languages</h2>
                    <p class="mo-side-text">{{ $c->languages }}</p>
                </section>
            @endif

            @if ($certs->count())
                <section class="mo-side-sec">
                    <h2 class="mo-side-title">Certifications</h2>
                    <ul class="mo-list">
                        @foreach ($certs as $cert)
                            <li>
                                <b>{{ $cert['name'] }}</b> <span>{{ $cert['type_label'] }}</span>
                                @if ($cert['display_details'])<div>{{ $cert['display_details'] }}</div>@endif
                                @if ($cert['credential_url'])<a href="{{ $cert['credential_url'] }}" target="_blank" rel="noopener noreferrer">Credential</a>@endif
                                @if ($cert['credential_id'])<div>Credential ID: {{ $cert['credential_id'] }}</div>@endif
                                @if ($cert['certificate_url'])<a href="{{ $cert['certificate_url'] }}" target="_blank" rel="noopener noreferrer">View certificate</a>@endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>

        <main class="mo-main">
            <section class="mo-sec">
                <h2 class="mo-title">Profile</h2>
                <p class="mo-text">{{ $summary }}</p>
            </section>

            @if (count($exps))
                <section class="mo-sec">
                    <h2 class="mo-title">Work experience</h2>
                    <div class="mo-timeline">
                        @foreach ($exps as $experience)
                            <article class="mo-timeline-item">
                                <div class="mo-item-head">
                                    <b>{{ $experience['title'] ?? '' }}</b>
                                    <span class="mo-date">{{ $period($experience) }}</span>
                                </div>
                                <div class="mo-sub">{{ $experience['company'] ?? '' }}</div>
                                @if (!empty($experience['description']))
                                    <p class="mo-text">{{ $experience['description'] }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (count($edus))
                <section class="mo-sec">
                    <h2 class="mo-title">Education</h2>
                    <div class="mo-timeline">
                        @foreach ($edus as $education)
                            <article class="mo-timeline-item">
                                <div class="mo-item-head">
                                    <b>{{ $education['degree'] ?? '' }}</b>
                                    <span class="mo-date">{{ $education['year'] ?? '' }}</span>
                                </div>
                                <div class="mo-sub">{{ $education['institution'] ?? '' }}</div>
                                @if (!empty($education['major']) || !empty($education['result']))
                                    <p class="mo-text">{{ collect([$education['major'] ?? '', $education['result'] ?? ''])->filter()->implode(' - ') }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (count($projs))
                <section class="mo-sec">
                    <h2 class="mo-title">Projects</h2>
                    <div class="mo-projects">
                        @foreach ($projs as $project)
                            <article class="mo-project">
                                <b>{{ $project['title'] ?? '' }}</b>
                                @if (!empty($project['description']))
                                    <p class="mo-text">{{ $project['description'] }}</p>
                                @endif
                                @if (!empty($project['link']))
                                    <a href="{{ $project['link'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://(www\.)?#', '', $project['link']) }}</a>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (count($awards))
                <section class="mo-sec">
                    <h2 class="mo-title">Awards &amp; Achievements</h2>
                    <div class="mo-awards">
                        @foreach ($awards as $a)
                            <article class="mo-award">
                                <b>{{ $a['title'] ?? '' }}</b>
                                <span class="mo-date">{{ $a['year'] ?? '' }}</span>
                                <div class="mo-sub">{{ $a['organization'] ?? '' }}</div>
                                @if (!empty($a['description']))<p class="mo-text">{{ $a['description'] }}</p>@endif
                                @if (!empty($a['proof_url']))<a href="{{ $a['proof_url'] }}" target="_blank" rel="noopener">Proof</a>@endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </main>
    </div>
</div>

<style>
    body.candidate .mo-sheet {
        max-width: 860px;
        margin: 0 auto;
        overflow: hidden;
        background: #fff;
        color: #252a32;
        font-family: var(--sans);
        line-height: 1.5;
    }
    body.candidate .mo-banner {
        min-height: 150px;
        display: flex;
        align-items: center;
        padding: 16px 30px 16px 270px;
        background: #303948;
        color: #fff;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    body.candidate .mo-name {
        margin: 0;
        font-family: var(--head);
        font-size: 2.4rem;
        font-weight: 800;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }
    body.candidate .mo-role {
        margin-top: 5px;
        color: #e2e6ed;
        font-size: .9rem;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    body.candidate .mo-layout {
        display: grid;
        grid-template-columns: 230px minmax(0, 1fr);
        align-items: stretch;
    }
    body.candidate .mo-sidebar {
        position: relative;
        min-width: 0;
        padding: 72px 22px 30px;
        background: #e5e6e8;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    body.candidate .mo-avatar {
        position: absolute;
        top: -104px;
        left: 28px;
        width: 116px;
        height: 116px;
        overflow: hidden;
        border: 4px solid #fff;
        border-radius: 50%;
        background: #eaf1f8;
        box-shadow: 0 2px 8px rgba(20, 28, 40, .18);
    }
    body.candidate .mo-avatar img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    body.candidate .mo-side-sec {
        margin: 0 0 24px;
        break-inside: avoid;
    }
    body.candidate .mo-side-title,
    body.candidate .mo-title {
        margin: 0 0 12px;
        padding-bottom: 6px;
        border-bottom: 1px solid #69717e;
        color: #303948;
        font-family: var(--head);
        font-size: .86rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }
    body.candidate .mo-contact-list,
    body.candidate .mo-list {
        display: grid;
        gap: 7px;
        margin: 0;
        padding: 0;
        list-style: none;
        font-size: .78rem;
        overflow-wrap: anywhere;
    }
    body.candidate .mo-contact-list li {
        display: grid;
        grid-template-columns: 54px minmax(0, 1fr);
        gap: 5px;
    }
    body.candidate .mo-contact-list b {
        color: #303948;
    }
    body.candidate .mo-contact-list a {
        color: inherit;
        overflow-wrap: anywhere;
    }
    body.candidate .mo-list li {
        position: relative;
        padding-left: 12px;
    }
    body.candidate .mo-list li::before {
        position: absolute;
        left: 0;
        content: "-";
    }
    body.candidate .mo-list a { color: #303948; }
    body.candidate .mo-side-text,
    body.candidate .mo-text {
        margin: 0;
        color: #333a44;
        font-size: .83rem;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }
    body.candidate .mo-main {
        display: grid;
        align-content: start;
        gap: 25px;
        min-width: 0;
        padding: 28px 30px 32px;
        background: #fff;
    }
    body.candidate .mo-sec {
        min-width: 0;
        margin: 0;
        break-inside: avoid;
    }
    body.candidate .mo-title {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
        font-size: .9rem;
    }
    body.candidate .mo-title::after {
        flex: 1;
        height: 1px;
        background: #69717e;
        content: "";
    }
    body.candidate .mo-timeline {
        position: relative;
        display: grid;
        gap: 17px;
        padding-left: 21px;
    }
    body.candidate .mo-timeline::before {
        position: absolute;
        top: 5px;
        bottom: 5px;
        left: 4px;
        width: 1px;
        background: #aab0b9;
        content: "";
    }
    body.candidate .mo-timeline-item {
        position: relative;
        min-width: 0;
        break-inside: avoid;
    }
    body.candidate .mo-timeline-item::before {
        position: absolute;
        top: 5px;
        left: -21px;
        width: 10px;
        height: 10px;
        border: 2px solid #303948;
        border-radius: 50%;
        background: #fff;
        content: "";
    }
    body.candidate .mo-item-head {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        font-size: .86rem;
    }
    body.candidate .mo-item-head b {
        min-width: 0;
        overflow-wrap: anywhere;
    }
    body.candidate .mo-date {
        flex: 0 0 auto;
        color: #4a5361;
        font-size: .75rem;
        font-weight: 600;
    }
    body.candidate .mo-sub {
        color: #4a5361;
        font-size: .8rem;
    }
    body.candidate .mo-timeline-item .mo-text {
        margin-top: 5px;
    }
    body.candidate .mo-projects {
        display: grid;
        gap: 12px;
    }
    body.candidate .mo-project {
        min-width: 0;
        break-inside: avoid;
    }
    body.candidate .mo-project > b {
        font-size: .85rem;
    }
    body.candidate .mo-project a {
        display: inline-block;
        margin-top: 4px;
        color: #303948;
        font-size: .78rem;
        overflow-wrap: anywhere;
    }
    body.candidate .mo-awards {
        display: grid;
        gap: 12px;
    }
    body.candidate .mo-award {
        min-width: 0;
        break-inside: avoid;
    }
    body.candidate .mo-award > b {
        font-size: .85rem;
    }
    body.candidate .mo-award a {
        display: inline-block;
        margin-top: 4px;
        color: #303948;
        font-size: .78rem;
        overflow-wrap: anywhere;
    }
    @media (max-width: 640px) {
        body.candidate .mo-banner {
            min-height: 180px;
            justify-content: center;
            padding: 24px 20px 82px;
            text-align: center;
        }
        body.candidate .mo-layout {
            grid-template-columns: 1fr;
        }
        body.candidate .mo-sidebar {
            padding: 68px 24px 8px;
        }
        body.candidate .mo-avatar {
            top: -88px;
            left: 50%;
            width: 104px;
            height: 104px;
            transform: translateX(-50%);
        }
        body.candidate .mo-main {
            padding: 24px;
        }
    }
    @media print {
        body.candidate .mo-sheet {
            max-width: none;
            overflow: visible;
        }
        body.candidate .mo-banner,
        body.candidate .mo-sidebar,
        body.candidate .mo-avatar {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
