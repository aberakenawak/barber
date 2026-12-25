</main>
<?php
$am = ($_SESSION['lang'] ?? '') === 'am';
$b  = $base ?? '';
$columns = [
  ($am ? 'መለያ' : 'Account') => [
    'book.php'               => $am ? 'ቀጠሮ ይያዙ' : 'Book now',
    'customer/dashboard.php' => $am ? 'የእኔ ቀጠሮዎች' : 'My appointments',
    'login.php'              => $am ? 'ይግቡ' : 'Log in',
  ],
  ($am ? 'ሱቃችን' : 'The shop') => [
    'services.php'    => $am ? 'አገልግሎቶች' : 'Services',
    'gallery.php'     => $am ? 'ፎቶዎች' : 'Gallery',
    'index.php#about' => $am ? 'ስለ እኛ' : 'About us',
  ],
  ($am ? 'መረጃ' : 'Visit') => [
    'queue.php'           => $am ? 'ወረፋ' : 'Live queue',
    'gallery.php#find-us' => $am ? 'አድራሻ' : 'Location',
    'register.php'        => $am ? 'ይመዝገቡ' : 'Register',
  ],
];
?>
<style>
  .pro-footer { background:#14213d; color:#fff; }
  .pro-footer a { color:rgba(255,255,255,.75); text-decoration:none; }
  .pro-footer a:hover { color:#c9a227; }
  .pro-footer .social { display:inline-block; border:1px solid #c9a227; border-radius:4px; padding:8px 16px; }
</style>
<footer class="pro-footer mt-5">
  <div class="pole"></div>
  <div class="container py-5">
    <div class="row g-4">
      <div class="col-lg-5">
        <h2 class="h3">✂ Expert Barber Shop</h2>
        <p class="opacity-75" style="max-width:380px">
          <?= $am ? 'በፊጋ የሚገኝ የወንዶች ፀጉር ቤት። ፌድ፣ ቴፐር እና የፀጉር ዲዛይኖች።' : 'A men’s barbershop in Figa for clean fades, tapers and hair designs. Book online and skip the wait.' ?>
        </p>
        <p class="mb-3"><?= e(setting('shop_address')) ?><br>
          <a href="tel:<?= e(setting('shop_phone')) ?>"><?= e(setting('shop_phone')) ?></a></p>
        <a class="social" href="https://www.tiktok.com/@amanbarber_1" target="_blank" rel="noopener">♪ TikTok @amanbarber_1</a>
      </div>
      <?php foreach ($columns as $heading => $items): ?>
        <div class="col-4 col-lg">
          <h3 class="h5 mb-3"><?= $heading ?></h3>
          <?php foreach ($items as $url => $label): ?>
            <p class="mb-2"><a href="<?= $b . $url ?>"><?= $label ?></a></p>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="border-top mt-4 pt-3 text-end"><small class="opacity-75">© <?= date('Y') ?> Expert Barber Shop. All rights reserved.</small></div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>