<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Đăng nhập', ENT_QUOTES, 'UTF-8') ?> | Lotte Hotel Hanoi</title>
    <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars(asset_url('favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/admin.css')) ?>">
</head>
<body class="auth-body"><?= $content ?></body>
</html>
