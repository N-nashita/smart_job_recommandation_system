@extends('layouts.candidate')

@section('title', 'Change Password — JobSphere')

@section('page-eyebrow', 'Candidate portal')
@section('page-title', 'Change Password')
@section('page-sub', 'Update your account password.')

@push('styles')
    <style>
        .password-input-wrap { position: relative; }
        .password-input-wrap input {
            box-sizing: border-box;
            width: 100%;
            min-height: 54px;
            padding: 14px 52px 14px 14px;
            font-size: 1rem;
            border: 1.5px solid var(--line);
            border-radius: 14px;
            background: #fff;
            color: var(--ink);
            outline: none;
        }
        .password-input-wrap input:focus {
            border-color: var(--accent-deep);
            box-shadow: 0 0 0 4px rgba(150, 23, 26, .1);
        }
        .password-visibility-toggle {
            position: absolute;
            top: 50%;
            right: 8px;
            display: grid;
            width: 38px;
            height: 38px;
            padding: 8px;
            place-items: center;
            transform: translateY(-50%);
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
        }
        .password-visibility-toggle:hover { color: var(--accent-deep); background: var(--mint); }
        .password-visibility-toggle:focus-visible { outline: 2px solid var(--accent-deep); outline-offset: 2px; }
        .password-visibility-toggle svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .password-visibility-toggle .pw-eye-slash { opacity: 0; }
        .password-visibility-toggle.is-visible .pw-eye-slash { opacity: 1; }
    </style>
@endpush

@section('page-actions')
    <a href="{{ route('candidate.profile.edit') }}" class="btn ghost sm">
        <svg class="ic"><use href="#i-arrow-r"/></svg> Back to profile
    </a>
@endsection

@section('main')
    <div class="glass card reveal" style="max-width:460px; margin:0 auto;">
        <div style="padding:22px;">
            <h3 style="font-size:1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin:0 0 18px">Change Password</h3>

            @if (session('success'))
                <p style="color:var(--accent-deep); font-weight:600; margin:0 0 16px; font-size:.9rem">{{ session('success') }}</p>
            @endif

            <form method="POST" action="{{ route('candidate.password.update') }}">
                @csrf
                @method('PATCH')

                <div class="f {{ $errors->has('current_password') ? 'err' : '' }}" style="display:flex; flex-direction:column; gap:8px; margin-bottom:14px">
                    <label class="input-label" for="current-password">Current password</label>
                    <div class="password-input-wrap">
                        <input id="current-password" name="current_password" type="password" required autocomplete="current-password">
                        <button class="password-visibility-toggle" type="button" aria-label="Show current password" aria-controls="current-password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="pw-eye-slash" d="M3 3l18 18"/></svg>
                        </button>
                    </div>
                    @error('current_password') <span class="msg-err">{{ $message }}</span> @enderror
                </div>

                <div class="f {{ $errors->has('password') ? 'err' : '' }}" style="display:flex; flex-direction:column; gap:8px; margin-bottom:14px">
                    <label class="input-label" for="new-password">New password</label>
                    <div class="password-input-wrap">
                        <input id="new-password" name="password" type="password" required autocomplete="new-password" minlength="8">
                        <button class="password-visibility-toggle" type="button" aria-label="Show new password" aria-controls="new-password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="pw-eye-slash" d="M3 3l18 18"/></svg>
                        </button>
                    </div>
                    @error('password') <span class="msg-err">{{ $message }}</span> @enderror
                </div>

                <div class="f {{ $errors->has('password_confirmation') ? 'err' : '' }}" style="display:flex; flex-direction:column; gap:8px; margin-bottom:14px">
                    <label class="input-label" for="confirm-new-password">Confirm new password</label>
                    <div class="password-input-wrap">
                        <input id="confirm-new-password" name="password_confirmation" type="password" required autocomplete="new-password" minlength="8">
                        <button class="password-visibility-toggle" type="button" aria-label="Show confirm new password" aria-controls="confirm-new-password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="pw-eye-slash" d="M3 3l18 18"/></svg>
                        </button>
                    </div>
                    @error('password_confirmation') <span class="msg-err">{{ $message }}</span> @enderror
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end">
                    <a href="{{ route('candidate.profile.edit') }}" class="btn ghost sm">Cancel</a>
                    <button class="btn primary" type="submit">Change password</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.password-visibility-toggle').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.getAttribute('aria-controls'));
                const show = input.type === 'password';

                input.type = show ? 'text' : 'password';
                button.classList.toggle('is-visible', show);
                button.setAttribute('aria-pressed', String(show));
                button.setAttribute(
                    'aria-label',
                    `${show ? 'Hide' : 'Show'} ${input.name === 'password_confirmation' ? 'confirm new password' : input.name === 'current_password' ? 'current password' : 'new password'}`
                );
            });
        });
    </script>
@endpush
