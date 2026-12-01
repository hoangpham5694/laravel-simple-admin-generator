<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('sag.page_name') }} | Log in</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('sag/plugins/fontawesome-free/css/all.min.css')}}">
    <!-- icheck bootstrap -->
    <link rel="stylesheet" href="{{asset('sag/plugins/icheck-bootstrap/icheck-bootstrap.min.css')}}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('sag/dist/css/adminlte.min.css')}}">
</head>
<body class="hold-transition login-page">
<div class="login-box">
    <div class="login-logo">
        <a><b>{{ config('sag.page_name') }}</b></a>
    </div>
    <!-- /.login-logo -->
    <div class="card">
        <div class="card-body login-card-body">
            <p class="login-box-msg">Sign in to start your session</p>

            <form action="{{route('sag.login')}}" method="post"
                @if($captchaField === 'g-recaptcha-response')
                    data-recaptcha-site-key="{{ config('sag.recaptcha.site_key') }}"
                    data-recaptcha-action="{{ $captchaAction }}"
                @endif
            >
                @csrf
                @if($captchaField === 'g-recaptcha-response')
                    <input type="hidden" name="g-recaptcha-response" value="">
                    <p class="text-danger" role="alert" data-recaptcha-error hidden>
                        Could not verify reCAPTCHA. Please try again.
                    </p>
                    <noscript><p class="text-danger">Enable JavaScript to complete reCAPTCHA verification.</p></noscript>
                @endif
                @if($captchaField !== null)
                    @error($captchaField)
                        <p class="text-danger" role="alert">{{ $message }}</p>
                    @enderror
                @endif
                <div class="form-group">
                    <div class="input-group">
                        <input type="email" value="{{old('email')}}" name="email" class="form-control" placeholder="Email">
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-envelope"></span>
                            </div>
                        </div>
                    </div>
                    @error('email')
                        <small class="form-text text-danger">{{ $message }}</small>
                    @enderror

                </div>
                <div class="input-group mt-3">
                    <div class="input-group">
                        <input type="password" name="password" class="form-control" placeholder="Password">
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-lock"></span>
                            </div>
                        </div>
                    </div>
                    @error('password')
                        <small class="form-text text-danger">{{ $message }}</small>
                    @enderror
                </div>


                @if($captchaField === 'cf-turnstile-response')
                    @php($theme = config('sag.turnstile.theme', 'auto'))
                    @php($appearance = config('sag.turnstile.appearance'))
                    <div class="cf-turnstile mt-3" data-sitekey="{{ config('sag.turnstile.site_key') }}"
                         data-action="{{ $captchaAction }}" data-size="flexible"
                         data-theme="{{ in_array($theme, ['light', 'dark'], true) ? $theme : 'auto' }}"
                         @if(in_array($appearance, ['always', 'execute', 'interaction-only'], true))
                             data-appearance="{{ $appearance }}"
                         @endif
                    ></div>
                    <noscript><p class="text-danger">Enable JavaScript to complete Turnstile verification.</p></noscript>
                @endif

                <div class="row mt-3">
                    <div class="col-8">
                        <div class="icheck-primary">
                            <input
                                type="checkbox"
                                id="remember"
                                name="remember"
                                value="1"
                                @checked(old('remember'))
                            >
                            <label for="remember">
                                Remember Me
                            </label>
                        </div>
                    </div>
                    <!-- /.col -->
                    <div class="col-4">
                        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                    </div>
                    <!-- /.col -->
                </div>
            </form>


{{--            <p class="mb-1">--}}
{{--                <a href="forgot-password.html">I forgot my password</a>--}}
{{--            </p>--}}

        </div>
        <!-- /.login-card-body -->
    </div>
</div>
<!-- /.login-box -->

<!-- jQuery -->
<script src="{{asset('sag/plugins/jquery/jquery.min.js')}}"></script>
<!-- Bootstrap 4 -->
<script src="{{asset('sag/plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
<!-- AdminLTE App -->
<script src="{{asset('sag/dist/js/adminlte.min.js')}}"></script>
@if($captchaField === 'g-recaptcha-response')
    <script src="https://www.google.com/recaptcha/api.js?render={{ config('sag.recaptcha.site_key') }}" defer></script>
    <script>
        (() => {
            const form = document.querySelector('[data-recaptcha-site-key]');
            const button = form.querySelector('button[type="submit"]');
            const token = form.elements.namedItem('g-recaptcha-response');
            const error = form.querySelector('[data-recaptcha-error]');
            const { recaptchaSiteKey, recaptchaAction } = form.dataset;

            function reset() {
                button.disabled = false;
                token.value = '';
            }

            form.addEventListener('submit', async event => {
                event.preventDefault();
                if (button.disabled) return;

                button.disabled = true;
                error.hidden = true;
                let timeout;

                try {
                    const captcha = window.grecaptcha;
                    if (!recaptchaSiteKey || !captcha) throw new Error('reCAPTCHA unavailable');

                    const response = await new Promise((resolve, reject) => {
                        timeout = setTimeout(() => reject(new Error('reCAPTCHA timeout')), 10000);
                        captcha.ready(async () => {
                            try {
                                resolve(await captcha.execute(recaptchaSiteKey, { action: recaptchaAction }));
                            } catch (reason) {
                                reject(reason);
                            }
                        });
                    });

                    if (!response) throw new Error('Empty reCAPTCHA response');
                    token.value = response;
                    HTMLFormElement.prototype.submit.call(form);
                } catch {
                    reset();
                    error.hidden = false;
                } finally {
                    clearTimeout(timeout);
                }
            });

            window.addEventListener('pageshow', reset);
        })();
    </script>
@elseif($captchaField === 'cf-turnstile-response')
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" defer></script>
@endif
</body>
</html>
