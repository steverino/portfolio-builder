<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portfolio Builder</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e7e8eb; color: #1b2023; font-family: Arial, sans-serif; border-top: 8px solid #efb21d; }
        main { max-width: 760px; margin: 10vh auto; padding: 32px; }
        h1 { font-size: clamp(36px, 7vw, 64px); }
        p { line-height: 1.7; }
        .button { display: inline-block; margin-top: 20px; padding: 14px 24px; background: #efb21d; color: #1b2023; text-decoration: none; font-weight: bold; border-radius: 4px; }
    </style>
</head>
<body>
    <main>
        <h1>Portfolio Builder</h1>
        <p>Create and maintain your professional portfolio.</p>
        <a class="button" href="{{ route('login') }}">Manage your portfolio</a>
    </main>
</body>
</html>
