<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="{{ wpsp_asset('auth/main.css') }}" />
    <title>Sign in</title>
</head>

<body>
<div class="main">
{{--    <div class="header">--}}
{{--        <img src="/img/github-logo.svg" alt="" width="48" height="48" />--}}
{{--    </div>--}}

    <div class="signIn">
        Sign in
    </div>

    @include('auth.message')

    <form method="POST" action="{{ wpsp_route('Apis', 'auth.login', true) }}" class="form">
	    <?php wpsp_nonce_field('wp_rest'); ?>
        <label for="login">Username or email address</label>
        <input type="text" name="login" id="login" tabindex="1" value="admin"/>
        <label for="password">Password
            <a class="label-link" href="{{ wpsp_route('RewriteFrontPages', 'auth.forgot_password', true) }}"> Forgot password? </a>
        </label>
        <input type="text" name="password" id="password" tabindex="1" value="123@123##"/>
        <div style="display: flex; align-items: center;">
            <input type="checkbox" class="checkbox" name="remember" id="remember" tabindex="2" />
            <label for="remember" style="margin: 0 0 0 5px; font-weight: inherit;">Remember me</label>
        </div>
        <input type="submit" name="commit" value="Sign In" tabindex="3" class="lastInput"/>
    </form>
    <div class="login-callout">
        New user? <a href="{{ wpsp_route('RewriteFrontPages', 'auth.register', true) }}">Create an account</a>.
    </div>

    <div class="footer">
        <ul>
            <li><a href="#">Terms</a></li>
            <li><a href="#">Privacy</a></li>
            <li><a href="#">Security</a></li>
            <li><a href="#">Contact OceanCodex</a></li>
        </ul>
    </div>
</div>
</body>
</html>