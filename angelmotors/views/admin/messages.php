<?php view('layouts/admin_header', ['title' => $title, 'section' => $section]); ?>

<nav class="status-tabs" aria-label="Filter messages">
  <a href="<?= e(url('admin/messages.php')) ?>" class="<?= $filter === '' ? 'is-active' : '' ?>">All</a>
  <a href="<?= e(url('admin/messages.php?filter=unread')) ?>" class="<?= $filter === 'unread' ? 'is-active' : '' ?>">Unread <em><?= (int) $unread ?></em></a>
</nav>

<section class="panel">
  <?php if (!$rows): ?>
    <div class="empty"><p><?= $filter ? 'No unread messages.' : 'No messages yet. Messages sent from the Contact page appear here.' ?></p></div>
  <?php else: ?>
    <ul class="inbox">
      <?php foreach ($rows as $m): $open = $openId === (int) $m['id']; ?>
        <li class="inbox__item <?= (int) $m['is_read'] ? '' : 'is-unread' ?> <?= $open ? 'is-open' : '' ?>" id="m<?= (int) $m['id'] ?>">
          <a class="inbox__summary" href="<?= e(query_url('admin/messages.php', ['filter' => $filter, 'open' => $open ? '' : $m['id']])) ?>#m<?= (int) $m['id'] ?>">
            <span class="avatar"><?= e(strtoupper(mb_substr($m['name'], 0, 1))) ?></span>
            <span class="inbox__who"><strong><?= e($m['name']) ?></strong><span class="muted small"><?= e($m['email']) ?></span></span>
            <span class="inbox__preview"><?= e(mb_strimwidth($m['message'], 0, 90, '…')) ?></span>
            <time class="muted small"><?= e(format_date($m['created_at'], 'j M, g:ia')) ?></time>
          </a>
          <?php if ($open): ?>
            <div class="inbox__body">
              <p><?= nl2br(e($m['message'])) ?></p>
              <div class="inbox__actions">
                <a class="btn btn--red btn--sm" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: your message to AngelMotors') ?>"><?= icon('mail') ?> Reply by email</a>
                <?php if ($m['phone']): ?>
                  <a class="btn btn--light btn--sm" href="tel:<?= e($m['phone']) ?>"><?= icon('phone') ?> <?= e($m['phone']) ?></a>
                  <a class="btn btn--light btn--sm" href="https://wa.me/233<?= e(substr($m['phone'], 1)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('actions/admin/messages.php')) ?>">
                  <?= csrf_field() ?><input type="hidden" name="op" value="unread"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                  <button class="btn btn--light btn--sm" type="submit">Mark unread</button>
                </form>
                <form method="post" action="<?= e(url('actions/admin/messages.php')) ?>" data-confirm="Delete this message?">
                  <?= csrf_field() ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                  <button class="btn btn--danger btn--sm" type="submit">Delete</button>
                </form>
              </div>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<?php view('layouts/admin_footer'); ?>
