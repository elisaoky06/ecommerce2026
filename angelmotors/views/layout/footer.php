<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
$phone   = (string) config('business.phone', '');
$email   = (string) config('business.email', '');
$address = (string) config('business.address', '');
$footerCategories = empty($minimal) ? (new Category())->topLevel() : [];
?>
</main>

<?php if (($minimal ?? null) === 'split'): ?>
<?php elseif (!empty($minimal)): ?>
<footer class="site-footer site-footer--minimal">
  <div class="container site-footer__bottom">
    <span>© <?= date('Y') ?> <?= e(config('app.name', 'AngelMotors')) ?> · <?= e($address) ?></span>
    <span><?php if ($phone): ?>Need help? <a href="https://wa.me/<?= e(preg_replace('/\D/', '', $phone)) ?>" target="_blank" rel="noopener"><?= e($phone) ?></a><?php endif; ?></span>
  </div>
</footer>
<?php else: ?>
<footer class="site-footer" id="contact">
  <div class="container site-footer__hero">
    <a href="<?= e(url('index.php')) ?>" class="site-footer__logo"><?php view('layout/logo', ['tone' => 'light', 'size' => 'lg']); ?></a>
    <p class="site-footer__big">Genuine parts.<br>Honest prices.</p>
    <a class="see-link see-link--light" href="<?= e(url('views/shop.php')) ?>">See catalogue <span aria-hidden="true">⟶</span></a>
  </div>
  <div class="container site-footer__grid">
    <div class="site-footer__brand">
      <h4>About</h4>
      <p>Genuine parts, honest prices and skilled mechanics. Shop online, then collect in store or have it delivered.</p>
      <div class="pay-badges" aria-label="Payment methods we accept">
        <span>MTN MoMo</span><span>Telecel Cash</span><span>AT Money</span><span>Visa</span><span>Mastercard</span>
      </div>
    </div>

    <div>
      <h4>Shop</h4>
      <ul>
        <?php foreach (array_slice($footerCategories, 0, 6) as $c): ?>
          <li><a href="<?= e(query_url('views/shop.php', ['category' => $c['slug']])) ?>"><?= e($c['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div>
      <h4>Help</h4>
      <ul>
        <li><a href="<?= e(url('views/returns.php')) ?>">Return policy</a></li>
        <li><a href="<?= e(url('views/coming_soon.php?feature=pricing')) ?>">Transparent pricing</a></li>
        <li><a href="<?= e(url('views/faq.php')) ?>">FAQ</a></li>
        <li><a href="<?= e(url('views/credits.php')) ?>">Image credits</a></li>
        <li><a href="<?= e(url('views/book_service.php')) ?>">Book a service</a></li>
        <li><a href="<?= e(url('views/team.php')) ?>">Meet The Angels</a></li>
        <li><a href="<?= e(url(Auth::check() ? 'views/account.php' : 'views/login.php')) ?>">My account</a></li>
      </ul>
    </div>

    <div>
      <h4>Visit us</h4>
      <ul class="site-footer__contact">
        <?php if ($address): ?><li><?= icon('pin') ?><span><?= e($address) ?></span></li><?php endif; ?>
        <?php if ($phone): ?><li><?= icon('phone') ?><a href="https://wa.me/<?= e(preg_replace('/\D/', '', $phone)) ?>" target="_blank" rel="noopener"><?= e($phone) ?></a></li><?php endif; ?>
        <?php if ($email): ?><li><?= icon('mail') ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
        <li><?= icon('clock') ?><span>Mon–Sat 8:00–17:00<br>Sunday closed</span></li>
      </ul>
    </div>
  </div>
  <div class="container site-footer__bottom">
    <span>© <?= date('Y') ?> <?= e(config('app.name', 'AngelMotors')) ?>. All rights reserved.</span>
    <span>All prices in Ghana cedis (GHS).<?php if (Auth::isAdmin()): ?> · <a class="footer-staff" href="<?= e(url('views/admin/admin_dashboard.php')) ?>">Admin dashboard</a><?php endif; ?></span>
  </div>
</footer>
</div><!-- /.shell -->
<?php view('layout/tabbar'); ?>
<?php endif; ?>

<?php if (!empty($GLOBALS['__maps'])): ?><script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" defer></script><?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/viewer3d.js')) ?>" defer></script>
</body>
</html>
<?php clear_old_input(); ?>
