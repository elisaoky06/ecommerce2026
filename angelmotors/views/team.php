<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

$members = (new TeamMember())->active();

// Start centred on the lead (e.g. the CEO), otherwise the middle person.
$start = 0;
foreach ($members as $i => $m) {
    if ((int) $m['is_lead'] === 1) {
        $start = $i;
        break;
    }
}
if ($members && !array_filter($members, fn ($m) => (int) $m['is_lead'] === 1)) {
    $start = intdiv(count($members) - 1, 2);
}

// Data for the page below.
extract([
    'title'           => 'Meet The Angels',
    'nav'             => 'team',
    'metaDescription' => 'Meet the AngelMotors team: our founder and the mechanics who look after your car.',
    'members'         => $members,
    'start'           => $start,
]);

view('layout/header', ['title' => $title, 'nav' => $nav, 'metaDescription' => $metaDescription]);

$initials = function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
};
$socials = ['facebook_url' => 'facebook', 'instagram_url' => 'instagram', 'linkedin_url' => 'linkedin'];
?>

<section class="section team-page">
  <div class="container">
    <div class="team-stage">
      <header class="team-stage__head">
        <h1 class="team-stage__title">Meet The Angels</h1>
        <p class="team-stage__lead">The people behind AngelMotors, from our founder to the mechanics who look after your car.</p>
      </header>

      <?php if (!$members): ?>
        <div class="empty"><p>Our team profiles are coming soon.</p></div>
      <?php else: ?>
        <div class="team-carousel" data-team data-start="<?= (int) $start ?>">
          <div class="team-track" data-team-track role="list">
            <?php foreach ($members as $i => $m): ?>
              <article class="team-card <?= $i === $start ? 'is-active' : '' ?>" data-team-card data-index="<?= $i ?>" role="listitem"
                       tabindex="0" aria-label="<?= e($m['name'] . ', ' . $m['role']) ?>">
                <div class="team-card__photo">
                  <a class="team-card__link" href="<?= e(url('views/team_member.php?id=' . $m['id'])) ?>" aria-label="Read about <?= e($m['name']) ?>" tabindex="-1">
                    <?php if ($m['photo_path']): ?>
                      <img src="<?= e(url($m['photo_path'])) ?>" alt="<?= e($m['name']) ?>" loading="lazy">
                    <?php else: ?>
                      <span class="team-card__monogram" aria-hidden="true"><?= e($initials($m['name'])) ?></span>
                    <?php endif; ?>
                    <span class="team-card__hint"><?= icon('user') ?> View profile</span>
                  </a>
                  <?php
                    $links = [];
                    foreach ($socials as $col => $network) {
                        if (!empty($m[$col])) {
                            $links[$network] = $m[$col];
                        }
                    }
                  ?>
                  <?php if ($links): ?>
                    <div class="team-card__social">
                      <?php foreach ($links as $network => $href): ?>
                        <a href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e($m['name'] . ' on ' . ucfirst($network)) ?>" tabindex="-1"><?= icon($network) ?></a>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <h2 class="team-card__name"><?= e($m['name']) ?></h2>
                <p class="team-card__role"><?= e($m['role']) ?></p>
              </article>
            <?php endforeach; ?>
          </div>

          <div class="team-controls">
            <span class="team-progress" aria-hidden="true"><span data-team-progress style="width: <?= round(($start + 1) / count($members) * 100, 2) ?>%"></span></span>
            <button type="button" class="round-btn round-btn--dark round-btn--sm" data-team-prev aria-label="Previous team member"><?= icon('arrow-left') ?></button>
            <button type="button" class="round-btn round-btn--dark round-btn--sm" data-team-next aria-label="Next team member"><?= icon('arrow-right') ?></button>
          </div>
        </div>

        <!-- Profile of the selected person -->
        <?php foreach ($members as $i => $m): ?>
          <section class="team-profile" data-team-profile="<?= $i ?>" <?= $i === $start ? '' : 'hidden' ?> aria-live="polite">
            <div class="team-profile__intro">
              <p class="eyebrow"><?= e($m['role']) ?></p>
              <h2 class="h2"><?= e($m['name']) ?></h2>
              <?php if ($m['years_experience']): ?>
                <p class="team-profile__years"><strong><?= (int) $m['years_experience'] ?>+</strong> years of experience</p>
              <?php endif; ?>
            </div>
            <div class="team-profile__body">
              <?php if ($m['bio']): ?><p><?= e($m['bio']) ?></p><?php endif; ?>
              <?php $tags = array_filter(array_map('trim', explode(',', (string) $m['specialties']))); ?>
              <?php if ($tags): ?>
                <ul class="tag-list"><?php foreach ($tags as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
              <?php endif; ?>
              <a class="link-arrow team-profile__more" href="<?= e(url('views/team_member.php?id=' . $m['id'])) ?>">Read more about <?= e(explode(' ', $m['name'])[0]) ?> <?= icon('arrow-right') ?></a>
            </div>
          </section>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section section--flush-top">
  <div class="container">
    <div class="book-block book-block--single">
      <div class="book-block__card">
        <p class="eyebrow">Work with the Angels</p>
        <h2 class="h2">Let our team look after your car</h2>
        <p>Book a service and we'll keep you updated at every stage, from confirmed to completed.</p>
        <div class="book-block__actions">
          <a class="btn btn--red" href="<?= e(url('views/book_service.php')) ?>">Book a service <?= icon('arrow-right') ?></a>
          <a class="btn btn--outline-light" href="<?= e(url('views/shop.php')) ?>">Shop parts</a>
        </div>
      </div>
      <div class="book-block__photo book-block__photo--a"><img src="<?= e(asset('images/photos/svc-diagnostics.jpg')) ?>" alt="Mechanic working on an engine" loading="lazy"></div>
    </div>
  </div>
</section>

<?php view('layout/footer'); ?>
