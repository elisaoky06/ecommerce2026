<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
require_once __DIR__ . '/../../settings/core.php';
Auth::requireAdmin();

// Data for the page below.
extract([
    'title'       => 'Technicians',
    'section'     => 'technicians',
    'technicians' => (new User())->technicians(true),
]);

view('layout/admin_header', ['title' => $title, 'section' => $section]);
$act = url('actions/admin_technicians_action.php');
?>
<div class="admin-form-layout admin-form-layout--wide-main">
  <section class="panel">
    <div class="panel__head"><h2 class="h4">Technicians</h2><span class="muted small"><?= count($technicians) ?></span></div>
    <p class="muted small">Technicians log in on the normal login page and land on their own <strong>My jobs</strong> dashboard. There they accept bookings, start the service, and mark it done and paid. You see every step in the <a class="text-link" href="<?= e(url('views/admin/admin_bookings.php')) ?>">Service schedule</a>.</p>
    <?php if (!$technicians): ?>
      <div class="empty"><p>No technicians yet. Add one using the form.</p></div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Technician</th><th>Phone</th><th class="num">Requests</th><th class="num">Active jobs</th><th class="num">Done</th><th class="num">Collected</th><th>Last login</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($technicians as $t): ?>
            <tr class="<?= (int) $t['is_active'] ? '' : 'is-muted' ?>">
              <td><strong><?= e($t['first_name'] . ' ' . $t['last_name']) ?></strong><br><span class="muted small"><?= e($t['email']) ?></span></td>
              <td><?= e($t['phone'] ?: '—') ?></td>
              <td class="num"><?= (int) $t['requests'] ?></td>
              <td class="num"><?= (int) $t['active_jobs'] ?></td>
              <td class="num"><?= (int) $t['done_jobs'] ?></td>
              <td class="num"><?= e(money($t['collected'])) ?></td>
              <td><?= $t['last_login_at'] ? e(format_date($t['last_login_at'], 'j M, g:ia')) : '<span class="muted">Never</span>' ?></td>
              <td>
                <form method="post" action="<?= e($act) ?>" data-confirm="Remove technician access? Their open requests go back to the open jobs; the account becomes a normal customer account.">
                  <?= csrf_field() ?><input type="hidden" name="op" value="remove"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                  <button class="btn btn--xs btn--light" type="submit">Remove</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <aside class="admin-form-side">
    <form class="panel admin-form" method="post" action="<?= e($act) ?>">
      <?= csrf_field() ?><input type="hidden" name="op" value="add">
      <h2 class="h4">Add a technician</h2>
      <p class="muted small">Ask the technician to <strong>create an account</strong> on the site first (Register). Then enter their email here to give them technician access.</p>
      <div class="field">
        <label for="t-email">Their account email</label>
        <input id="t-email" name="email" type="email" required placeholder="name@example.com">
      </div>
      <button class="btn btn--red btn--block" type="submit">Make technician</button>
    </form>
  </aside>
</div>

<?php view('layout/admin_footer'); ?>
