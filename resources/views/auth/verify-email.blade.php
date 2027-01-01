<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="{{ wpsp_asset('auth/main.css') }}" />
    <title>Email verification</title>
</head>

<body>
<div class="main">
    {{--    <div class="header">--}}
    {{--        <img src="/img/github-logo.svg" alt="" width="48" height="48" />--}}
    {{--    </div>--}}

    <div class="signIn">
        Email verification
    </div>

    @if(!empty($verified))
        <div class="form">
            {{ wpsp_trans('Your email address has been verified.', null, true) }} <a href="{{ home_url('/') }}">{{ wpsp_trans('Back to the home page', null, true) }}</a>.
        </div>
    @elseif(isset($resend) && $resend)
        <div class="form" style="background: #fffed3;">
            {{ wpsp_trans('A new verification link has been sent to your email address. Please check your inbox and activate your account.', null, true) }}
        </div>
    @else
        <div class="form">
            {{ wpsp_trans('We have sent a verification link to your email address. Please check your inbox and activate your account.', null, true) }}
        </div>
    @endif

    @if(empty($verified))
    <div class="login-callout">
        {{ wpsp_trans('Did not receive the email?', null, true) }} <a href="{{ wpsp_route('RewriteFrontPages', 'verification.resend', true) }}">{{ wpsp_trans('Send again', null, true) }}</a>.
    </div>
    @endif

    <div class="footer">
        <ul>
            <li><a href="#">Terms</a></li>
            <li><a href="#">Privacy</a></li>
            <li><a href="#">Security</a></li>
        </ul>
        <br/>
        <ul>
            <li><a href="#">OCEANCODEX</a></li>
        </ul>
    </div>
</div>
</body>
</html>