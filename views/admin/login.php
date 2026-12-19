<section class="admin-card" style="max-width:440px;margin:30px auto">
    <h2>Sign in to the admin panel</h2>
    <p>Only the administrator can access this area.</p>
    <form class="admin-form" method="post" action="/panel" autocomplete="on">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="login">
        <div class="form-row"><label for="username">Username</label><input class="admin-input" id="username" name="username" autocomplete="username" required autofocus></div>
        <div class="form-row"><label for="password">Password</label><input class="admin-input" id="password" name="password" type="password" autocomplete="current-password" required></div>
        <div class="admin-actions"><button class="admin-button" type="submit">Sign in</button></div>
    </form>
</section>
