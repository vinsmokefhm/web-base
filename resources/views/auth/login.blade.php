<!doctype html>
<html>
<head>
    <title>Login</title>
</head>
<body>
<h2>Login</h2>

@if ($errors->any())
    <p style="color:red">{{ $errors->first() }}</p>
@endif

<form method="POST" action="/login">
    @csrf

    <label>NIK</label><br>
    <input type="text" name="employee_id"><br><br>

    <label>Password</label><br>
    <input type="password" name="password"><br><br>

    <button type="submit">Login</button>
</form>
</body>
</html>
