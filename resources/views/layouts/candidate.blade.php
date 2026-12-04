@extends('layouts.base')

@push('styles')
    <link rel="stylesheet" href="/style/home-candidate.css">
    <link rel="stylesheet" href="/style/candidate-dashboard.css">
@endpush

@section('bodyclass', 'candidate')

@section('content')
    @include('partials.sprite')

    <div class="shell">
        @include('partials.candidate-sidebar')

        <main class="main">
            @hasSection('hide-topbar')
            @else
                <header class="topbar reveal">
                    <div class="topbar-left">
                        <div class="eyebrow">@yield('page-eyebrow', 'Candidate portal')</div>
                        <h1 style="margin-top:10px">@yield('page-title', 'JobSphere')</h1>
                        <p id="sub">@yield('page-sub')</p>
                    </div>
                    @hasSection('page-actions')
                        <div class="topbar-page-actions">
                            @yield('page-actions')
                        </div>
                    @endif
                </header>
            @endif

            @yield('main')
        </main>
    </div>

    @yield('modals')
    <div class="toast" id="toast" role="status"></div>
    @include('candidate.partials.apply-cv-modal')
@endsection

@prepend('scripts')
    <script src="{{ asset('js/candidate-shell.js') }}"></script>
@endprepend
