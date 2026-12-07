<footer class="site-footer" role="contentinfo">
    <div class="container footer-grid">
        <div class="footer-col">
            <div class="footer-logo">
                <span class="logo-mark logo-mark-sm"><i class="fa-solid fa-droplet"></i></span> DonorNexa
            </div>
            <p class="footer-desc">
                Connecting Donors. Bridging Lives. Saving Hope.<br>
                A smart emergency blood-donor coordination portal for Pakistani hospitals and volunteer donors.
            </p>
            <p class="footer-urdu">عطیہ خون، صدقہ جاریہ ہے</p>
        </div>
        <div class="footer-col">
            <h4 class="footer-heading">Navigate</h4>
            <ul class="footer-links">
                <li><a href="<?= url('') ?>">Home</a></li>
                <li><a href="<?= url('index.php') ?>#emergencies">Active Emergencies Board</a></li>
                <li><a href="<?= url('compatibility.php') ?>">ABO &amp; Rh Compatibility</a></li>
                <li><a href="<?= url('register.php') ?>">Become a Verified Donor</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4 class="footer-heading">Safeguards</h4>
            <ul class="footer-links footer-facts">
                <li><i class="fa-solid fa-lock"></i> Donor numbers masked until a request is accepted</li>
                <li><i class="fa-solid fa-hourglass-half"></i> Automatic 90-day recovery cooldown</li>
                <li><i class="fa-solid fa-bolt"></i> Row locking prevents unit over-allocation</li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?= date('Y') ?> DonorNexa</span>
            <span>Web Engineering CEP &middot; Department of Software Engineering</span>
        </div>
    </div>
</footer>

<!-- Pass the project base URL to JavaScript for the API calls -->
<script>
window.DonorNexaConfig = { baseUrl: <?= json_encode(BASE_URL) ?> };
</script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
