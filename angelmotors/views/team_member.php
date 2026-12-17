<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../settings/core.php';

$team = new TeamMember();
$member = $team->find(input_int($_GET, 'id'));
if (!$member || !(int) $member['is_active']) {
    http_response_code(404);
    view('errors/404', ['message' => "We couldn't find that team member"]);
    exit;
}

// Data for the page below.
extract([
    'title'           => $member['name'] . ' · ' . $member['role'],
    'nav'             => 'team',
    'metaDescription' => mb_strimwidth((string) ($member['bio'] ?: $member['name'] . ', ' . $member['role'] . ' at AngelMotors'), 0, 155, '…'),
    'member'          => $member,
    'others'          => array_values(array_filter($team->active(), fn ($m) => (int) $m['id'] !== (int) $member['id'])),
]);

view('layout/header', ['title' => $title, 'nav' => $nav, 'metaDescription' => $metaDescription]);

$initials = function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
};
$first = explode(' ', $member['name'])[0];
$tags = array_filter(array_map('trim', explode(',', (string) $member['specialties'])));
$socials = array_filter([
    'facebook'  => $member['facebook_url'],
    'instagram' => $member['instagram_url'],
    'linkedin'  => $member['linkedin_url'],
]);
?>

<section class="section section--tight">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Home</a><span>/</span>
      <a href="<?= e(url('views/team.php')) ?>">Meet The Angels</a><span>/</span>
      <span aria-current="page"><?= e($member['name']) ?></span>
    </nav>

    <article class="member">
      <div class="member__photo">
        <?php if ($member['photo_path']): ?>
          <img src="<?= e(url($member['photo_path'])) ?>" alt="<?= e($member['name']) ?>">
        <?php else: ?>
          <span class="team-card__monogram member__monogram" aria-hidden="true"><?= e($initials($member['name'])) ?></span>
        <?php endif; ?>
        <?php if ($member['years_experience']): ?>
          <span class="member__badge"><strong><?= (int) $member['years_experience'] ?>+</strong> years<br>experience</span>
        <?php endif; ?>
      </div>

      <div class="member__body">
        <span class="team-pill"><span class="team-pill__dot"></span>Meet the Angels</span>
        <h1 class="member__name"><?= e($member['name']) ?></h1>
        <p class="member__role"><?= e($member['role']) ?></p>

        <?php if ($member['bio']): ?>
          <div class="member__bio">
            <h2 class="small-heading">About <?= e($first) ?></h2>
            <p><?= nl2br(e($member['bio'])) ?></p>
          </div>
        <?php endif; ?>

        <?php if ($tags): ?>
          <h2 class="small-heading"><?= e($first) ?>'s specialties</h2>
          <ul class="tag-list tag-list--lg"><?php foreach ($tags as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>

        <?php if ($socials): ?>
          <div class="contact-socials">
            <?php foreach ($socials as $network => $href): ?>
              <a href="<?= e($href) ?>" target="_blank" rel="noopener" aria-label="<?= e($member['name'] . ' on ' . ucfirst($network)) ?>"><?= icon($network) ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="member__actions">
          <a class="btn btn--red" href="<?= e(url('views/book_service.php')) ?>"><?= icon('wrench') ?> Book a service</a>
          <a class="btn btn--outline" href="<?= e(url('views/team.php')) ?>"><?= icon('arrow-left') ?> Back to the team</a>
        </div>
      </div>
    </article>
  </div>
</section>

<?php if ($others): ?>
<section class="section section--flush-top">
  <div class="container">
    <div class="section-head">
      <div><p class="eyebrow">The team</p><h2 class="h2">Meet the other Angels</h2></div>
      <a class="link-arrow" href="<?= e(url('views/team.php')) ?>">Whole team <?= icon('arrow-right') ?></a>
    </div>
    <div class="mini-team">
      <?php foreach ($others as $o): ?>
        <a class="mini-team__card" href="<?= e(url('views/team_member.php?id=' . $o['id'])) ?>">
          <span class="mini-team__photo">
            <?php if ($o['photo_path']): ?><img src="<?= e(url($o['photo_path'])) ?>" alt="" loading="lazy"><?php else: ?><span class="team-card__monogram"><?= e($initials($o['name'])) ?></span><?php endif; ?>
          </span>
          <strong><?= e($o['name']) ?></strong>
          <span class="muted small"><?= e($o['role']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php view('layout/footer'); ?>
