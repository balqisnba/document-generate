<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In</title>
</head>
<body>
    <h1>Log In</h1>

    <form action="{{ route('login') }}" method="POST">
        @csrf
        <label for="email">Email:</label>
        <input name="email" type="email" value="{{ old('email') }}" required>
        <br>
        
        <label for="password">Password:</label>
        <input name="password" type="password" required>
        <br>

        <button type="submit">Log In</button>
    </form>

    @if(session('error'))
        <h1>{{ session('error') }}</h1>
    @endif

</body>
</html>