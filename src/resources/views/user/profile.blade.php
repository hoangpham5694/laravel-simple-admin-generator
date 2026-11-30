@extends('sag::layouts.app')
@section('content')
    @include('sag.components.page_header')
    <section class="content">
        <div class="row">
            <div class="col-lg-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Basic Info</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse" title="Collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <strong>Email</strong>
                        <p class="text-muted">
                            {{$admin->email}}
                        </p>
                        <hr>
                        <strong>First name</strong>
                        <p class="text-muted">{{$admin->first_name}}</p>
                        <hr>
                        <strong>Last name</strong>
                        <p class="text-muted">
                            {{$admin->last_name}}
                        </p>
                        <hr>
                        <strong>Is super user</strong>
                        <p class="text-muted">
                            @if($admin->is_super_user == 1)
                                Yes
                            @else
                                No
                            @endif
                        </p>
                    </div>
                    <div class="card-footer">
                        <button type="button" id="btnRedirect" data-url="{{url()->previous()}}" class="btn btn-default">Back</button>
                    </div>
                </div>
                <form method="POST" action="{{ route('sag.profile.password') }}" class="card card-secondary">
                    @csrf
                    @method('PUT')
                    <div class="card-header">
                        <h3 class="card-title">Change Password</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="current-password">Current password</label>
                            <input type="password" name="current_password" id="current-password"
                                   autocomplete="current-password" required
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror>
                            @error('current_password')
                                <div id="current-password-error" class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <fieldset class="form-group" id="password-mode" hidden>
                            <legend class="col-form-label pt-0">New password method</legend>
                            <div class="form-check">
                                <input type="radio" id="password-manual" name="password_mode" value="manual"
                                       class="form-check-input" checked>
                                <label for="password-manual" class="form-check-label">Enter a password</label>
                            </div>
                            <div class="form-check">
                                <input type="radio" id="password-random" name="password_mode" value="random"
                                       class="form-check-input">
                                <label for="password-random" class="form-check-label">Generate a strong password</label>
                            </div>
                        </fieldset>
                        <div id="generated-password-fields" class="form-group" hidden>
                            <label for="generated-password">Generated password</label>
                            <div class="input-group">
                                <input type="text" id="generated-password" class="form-control"
                                       autocomplete="off" spellcheck="false" readonly>
                                <div class="input-group-append">
                                    <button type="button" id="copy-password" class="btn btn-outline-secondary">Copy</button>
                                    <button type="button" id="regenerate-password" class="btn btn-outline-secondary">Regenerate</button>
                                </div>
                            </div>
                            <small class="form-text text-muted">Save a copy before changing your password.</small>
                            <small id="password-copy-status" role="status"></small>
                        </div>
                        <div id="manual-password-fields">
                            <div class="form-group">
                                <label for="new-password">New password</label>
                                <input type="password" name="password" id="new-password"
                                       autocomplete="new-password" minlength="8" required
                                       class="form-control @error('password') is-invalid @enderror"
                                       aria-describedby="new-password-hint password-strength @error('password') new-password-error @enderror"
                                       @error('password') aria-invalid="true" @enderror>
                                <small id="new-password-hint" class="form-text text-muted">Use at least 8 characters.</small>
                                <output id="password-strength" for="new-password" class="small" hidden></output>
                                @error('password')
                                    <div id="new-password-error" class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label for="password-confirmation">Confirm new password</label>
                                <input type="password" name="password_confirmation" id="password-confirmation"
                                       autocomplete="new-password" minlength="8" required class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Change password</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
@push('script')
    <script>
        (() => {
            const password = document.getElementById('new-password');
            const strength = document.getElementById('password-strength');

            function updateStrength() {
                const value = password.value;
                const characters = Array.from(value);
                const uniqueCharacters = new Set(characters).size;
                const characterTypes = [/\p{Ll}/u, /\p{Lu}/u, /\p{N}/u, /[\p{P}\p{S}]/u]
                    .filter(pattern => pattern.test(value)).length;
                let level = 'Weak';
                let color = 'text-danger';

                if (characters.length >= 14 && uniqueCharacters >= 8 && characterTypes >= 3) {
                    level = 'Strong';
                    color = 'text-success';
                } else if (characters.length >= 10 && uniqueCharacters >= 6 && characterTypes >= 2) {
                    level = 'Medium';
                    color = 'text-warning';
                }

                strength.hidden = value.length === 0;
                strength.className = `small ${color}`;
                strength.value = `Password strength: ${level}`;
            }

            password.addEventListener('input', updateStrength);
            updateStrength();

            if (!window.crypto?.getRandomValues) return;

            const mode = document.getElementById('password-mode');
            const random = document.getElementById('password-random');
            const manualFields = document.getElementById('manual-password-fields');
            const generatedFields = document.getElementById('generated-password-fields');
            const generated = document.getElementById('generated-password');
            const confirmation = document.getElementById('password-confirmation');
            const status = document.getElementById('password-copy-status');
            const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@';

            function generate() {
                const bytes = new Uint8Array(24);
                let value;
                do {
                    crypto.getRandomValues(bytes);
                    value = Array.from(bytes, byte => alphabet[byte & 63]).join('');
                } while (!/[A-Z]/.test(value) || !/[a-z]/.test(value) || !/[0-9]/.test(value) || !/[!@]/.test(value));

                return value;
            }

            function updatePassword(value) {
                generated.value = value;
                password.value = value;
                confirmation.value = value;
                status.textContent = '';
                updateStrength();
            }

            function updateMode() {
                manualFields.hidden = random.checked;
                generatedFields.hidden = !random.checked;
                password.readOnly = random.checked;
                confirmation.readOnly = random.checked;
                updatePassword(random.checked ? generate() : '');
            }

            mode.addEventListener('change', updateMode);
            document.getElementById('regenerate-password').addEventListener('click', () => updatePassword(generate()));
            document.getElementById('copy-password').addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(generated.value);
                    status.textContent = 'Password copied.';
                } catch {
                    generated.select();
                    status.textContent = document.execCommand?.('copy')
                        ? 'Password copied.'
                        : 'Password selected. Use your keyboard to copy it.';
                }
            });

            updateMode();
            mode.hidden = false;
        })();
    </script>
@endpush
