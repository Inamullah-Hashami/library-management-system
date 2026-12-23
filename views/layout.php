<?php
$workspacePages = [
    'dashboard'=>'Overview',
    'search'=>'Search',
    'books'=>'Books',
    'categories'=>'Categories',
    'members'=>'Members',
    'issues'=>'Issue book',
    'returns'=>'Returns',
    'fines'=>'Fines',
    'reports'=>'Reports',
    'notifications'=>'Notifications',
];
$adminPages = ($_SESSION['role'] ?? '') === 'super_admin'
    ? ['users'=>'Users', 'settings'=>'Settings', 'profile'=>'My profile']
    : ['profile'=>'My profile'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?=e($titles[$page] ?? 'Sign in')?> · Northstar Library</title>
    <link rel="stylesheet" href="<?=e($basePath)?>/assets/css/style.css">
</head>
<body class="app-page app-page-<?=e($page)?>">
<?php if ($page === 'login'): ?>
    <main class="login-screen">
        <section class="login-aside">
            <a class="login-brand" href="index.php">
                <span class="brand-mark">N</span>
                <span>Northstar<small>LIBRARY SYSTEM</small></span>
            </a>
            <div class="login-hero">
                <p class="eyebrow">LIBRARY OPERATIONS</p>
                <h1>More time for<br>the next chapter.</h1>
                <p>A considered workspace for the people who keep your library moving.</p>
                <div class="login-points">
                    <span><b>01</b> Collections</span>
                    <span><b>02</b> Members</span>
                    <span><b>03</b> Circulation</span>
                </div>
            </div>
            <div class="login-aside-footer">
                <span class="live-indicator"></span> Staff workspace
                <span class="login-footer-divider">/</span> Local installation
            </div>
            <div class="login-orbit orbit-one"></div>
            <div class="login-orbit orbit-two"></div>
        </section>
        <section class="login-main">
            <div class="login-card">
                <div class="login-card-top">
                    <div class="login-lock" aria-hidden="true">&#128274;</div>
                    <span class="eyebrow">STAFF ACCESS</span>
                </div>
                <h2>Welcome back</h2>
                <p class="login-copy">Sign in to continue to your library workspace.</p>
                <?php
                $flashMessage = $_SESSION['flash'] ?? null;
                unset($_SESSION['flash']);
                if ($flashMessage):
                    ?>
                    <div class="flash <?=e($flashMessage['kind'])?>"><?=e($flashMessage['msg'])?></div>
                <?php endif ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?=e(csrf())?>">
                    <input type="hidden" name="action" value="login">
                    <label>
                        Username or email
                        <input type="text" name="identifier" placeholder="Enter your username or email" required autocomplete="username" autofocus>
                    </label>
                    <label>
                        Password
                        <span class="password-control">
                            <input id="login-password" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                            <button type="button" class="password-toggle" data-password-toggle="login-password" aria-label="Show password">Show</button>
                        </span>
                    </label>
                    <button class="primary wide">Sign in <span aria-hidden="true">→</span></button>
                </form>
                <div class="login-security">
                    <span class="security-check">✓</span>
                    <span>Protected staff sign in<small>Your session cookie is protected from browser scripts.</small></span>
                </div>
                <div class="login-card-footer">Need an account? Contact your library administrator.</div>
            </div>
            <p class="login-main-footer">NORTHSTAR LIBRARY <span>·</span> ADMINISTRATION PORTAL</p>
        </section>
    </main>
<?php else: ?>
    <div class="shell">
        <aside class="sidebar">
            <a class="brand" href="index.php">
                <span class="brand-mark">N</span>
                <span>Northstar<small>LIBRARY SYSTEM</small></span>
            </a>
            <p class="nav-label">WORKSPACE</p>
            <?php foreach ($workspacePages as $key => $label): ?>
                <a class="nav-link <?=$page === $key ? 'active' : ''?>" href="?page=<?=$key?>">
                    <span class="nav-dot"></span><?=e($label)?>
                </a>
            <?php endforeach ?>
            <p class="nav-label">ADMINISTRATION</p>
            <?php foreach ($adminPages as $key => $label): ?>
                <a class="nav-link <?=$page === $key ? 'active' : ''?>" href="?page=<?=$key?>">
                    <span class="nav-dot"></span><?=e($label)?>
                </a>
            <?php endforeach ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?=e(csrf())?>">
                <input type="hidden" name="action" value="logout">
                <button class="nav-link signout"><span class="nav-dot"></span>Sign out</button>
            </form>
            <div class="side-foot">Library operations<br><strong>Ready for today</strong></div>
        </aside>
        <main class="main">
            <header class="topbar">
                <div>
                    <span class="eyebrow">LIBRARY OPERATIONS</span>
                    <h1><?=e($titles[$page])?></h1>
                </div>
                <div class="user-chip">
                    <span><?=e(strtoupper(substr($_SESSION['name'] ?? 'A', 0, 1)))?></span>
                    <div><b><?=e($_SESSION['name'] ?? 'Admin')?></b><small><?=e($_SESSION['role'] ?? 'Admin')?></small></div>
                </div>
            </header>
            <?php
            $flashMessage = $_SESSION['flash'] ?? null;
            unset($_SESSION['flash']);
            if ($flashMessage):
                ?>
                <div class="flash <?=e($flashMessage['kind'])?>"><?=e($flashMessage['msg'])?></div>
            <?php endif ?>
            <div class="content">
                <?php
                $pageViews = [
                    'search'=>__DIR__.'/../search/index.php',
                    'dashboard'=>__DIR__.'/../dashboard/index.php',
                    'books'=>__DIR__.'/../books/index.php',
                    'categories'=>__DIR__.'/../categories/index.php',
                    'members'=>__DIR__.'/../members/index.php',
                    'issues'=>__DIR__.'/../issues/index.php',
                    'returns'=>__DIR__.'/../returns/index.php',
                    'fines'=>__DIR__.'/../fines/index.php',
                    'reports'=>__DIR__.'/../reports/index.php',
                    'settings'=>__DIR__.'/../settings/index.php',
                    'profile'=>__DIR__.'/../profile/index.php',
                    'users'=>__DIR__.'/../users/index.php',
                    'notifications'=>__DIR__.'/../notifications/index.php',
                ];
                if (isset($pageViews[$page])) {
                    require $pageViews[$page];
                }
                ?>
            </div>
            <footer>Northstar Library <span>Secure staff workspace</span></footer>
        </main>
    </div>
<?php endif ?>
<script src="<?=e($basePath)?>/assets/js/app.js"></script>
</body>
</html>
