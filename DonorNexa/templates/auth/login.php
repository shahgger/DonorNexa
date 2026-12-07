<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <span class="auth-logo"><i class="fa-solid fa-droplet text-crimson"></i> Donor<strong>Nexa</strong></span>
            <h2>Sign In</h2>
            <p>Access your Donor, Hospital, or Admin portal</p>
        </div>

        <form action="<?= url('login.php') ?>" method="POST" class="auth-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-group">
                <label for="email"><i class="fa-solid fa-envelope"></i> Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="name@example.com" value="<?= e($oldEmail ?? '') ?>" required autofocus>
            </div>

            <div class="form-group">
                <label for="password"><i class="fa-solid fa-lock"></i> Password</label>
                <div class="password-input-wrap">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                    <button type="button" class="btn-toggle-pwd" onclick="togglePasswordVisibility('password', this)" aria-label="Toggle password visibility">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-check-row">
                <label class="custom-checkbox">
                    <input type="checkbox" name="remember" value="1">
                    <span class="checkmark"></span>
                    Remember me for 30 days
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In to Account
            </button>
        </form>

        <div class="test-credentials-box">
            <h4><i class="fa-solid fa-key"></i> Quick Test Credentials (Password: <code>Password@123</code>)</h4>
            <ul>
                <li><strong>Admin:</strong> <code>admin@donornexa.com</code></li>
                <li><strong>Hospital (Aga Khan):</strong> <code>contact@akuh.edu.pk</code></li>
                <li><strong>Donor (O- Universal):</strong> <code>usman.khan@gmail.com</code></li>
            </ul>
        </div>

        <div class="auth-footer">
            Don't have an account yet? <a href="<?= url('register.php') ?>">Register here</a>
        </div>
    </div>
</div>
