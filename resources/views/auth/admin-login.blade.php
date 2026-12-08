<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign in | AI Builds My Website</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3f5fb;color:#172033;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;padding:20px}.card{width:min(420px,100%);background:white;border:1px solid #e3e8f1;border-radius:22px;padding:32px;box-shadow:0 20px 60px #18264a12}.mark{width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#5756e8,#9285ff);display:grid;place-items:center;color:white;font-weight:900}.card h1{margin:22px 0 6px;font-size:26px;letter-spacing:-.04em}.muted{color:#667085;font-size:14px;line-height:1.6;margin:0 0 24px}label{display:block;font-size:12px;font-weight:800;margin:15px 0 7px}input{width:100%;padding:13px;border:1px solid #d7deea;border-radius:10px;font:inherit}button{width:100%;padding:14px;border:0;border-radius:11px;background:#5756e8;color:white;font-weight:800;margin-top:22px;cursor:pointer}.error{font-size:12px;color:#b42318;margin-top:6px}.foot{font-size:11px;color:#98a2b3;text-align:center;margin-top:20px}
    </style>
</head>
<body>
<div class="card">
    <div class="mark">AI</div>
    <h1>Welcome back</h1>
    <p class="muted">Sign in to manage your AI Builds My Website prototype.</p>
    <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <label for="email">Admin email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        @error('email')<div class="error">{{ $message }}</div>@enderror
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        @error('password')<div class="error">{{ $message }}</div>@enderror
        <button type="submit">Sign in</button>
    </form>
    <div class="foot">Private prototype admin area</div>
</div>
</body>
</html>
