<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vibo – Passwort zurücksetzen</title>
  <style>
    body {
      background-color: #121512;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
      margin: 0;
      padding: 40px 20px;
      color: #D0D5DD;
      text-align: center;
    }
    .email-container {
      max-width: 480px;
      margin: 0 auto;
      background-color: #1A1F1A;
      border: 1px solid #283028;
      border-radius: 20px;
      padding: 40px 32px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.3);
      text-align: left;
    }
    .email-title {
      font-size: 24px;
      font-weight: 700;
      color: #9AB17A;
      margin-top: 0;
      margin-bottom: 16px;
      line-height: 1.3;
    }
    .email-text {
      font-size: 15px;
      line-height: 1.6;
      color: #E0E4E0;
      margin-bottom: 24px;
    }
    .code-box {
      background-color: #242C24;
      border-radius: 12px;
      padding: 18px 24px;
      text-align: center;
      margin-bottom: 24px;
    }
    .code-value {
      font-size: 38px;
      font-weight: 700;
      letter-spacing: 6px;
      color: #9AB17A;
      margin: 0;
      line-height: 1;
      font-family: 'SF Mono', 'Fira Code', 'Fira Mono', 'Roboto Mono', monospace;
    }
    .email-footer {
      font-size: 13px;
      line-height: 1.5;
      color: #7B857A;
      margin: 0;
    }
  </style>
</head>
<body>
  <div class="email-container">
    <h1 class="email-title">Passwort zurücksetzen, {{ $name ?? 'Nutzer' }}! 🔑</h1>
    <p class="email-text">
      Du hast eine Anfrage zum Zurücksetzen deines Vibo-Passworts gestellt. Gib den folgenden Code in der App ein, um ein neues Passwort festzulegen:
    </p>
    <div class="code-box">
      <div class="code-value">{{ $code }}</div>
    </div>
    <p class="email-footer">
      Der Code ist 15 Minuten gültig. Falls du diese Anfrage nicht gestellt hast, ignoriere diese E-Mail – dein Passwort bleibt unverändert.
    </p>
  </div>
</body>
</html>
