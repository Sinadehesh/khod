<?php /** @var string $title @var string $body @var bool $contact */ $s = site_info(); ?>
<div class="wrap narrow">
  <h1 class="page-title"><?= e($title) ?></h1>
  <div class="panel prose">
    <?php foreach (preg_split('/\R{2,}/', trim($body)) as $para): if (trim($para) === '') continue; ?><p><?= nl2br(e($para)) ?></p><?php endforeach ?>
    <?php if (!empty($contact)): ?>
      <ul class="contact-list">
        <?php if ($s['phone']): ?><li><?= icon('phone') ?>تلفن: <a href="tel:<?= e(en_digits($s['phone'])) ?>" dir="ltr"><?= e(fa($s['phone'])) ?></a></li><?php endif ?>
        <?php if ($s['mobile']): ?><li><?= icon('phone') ?>موبایل: <a href="tel:<?= e(en_digits($s['mobile'])) ?>" dir="ltr"><?= e(fa($s['mobile'])) ?></a></li><?php endif ?>
        <?php if ($s['whatsapp']): ?><li><?= icon('chat') ?>واتساپ: <a href="https://wa.me/<?= e(preg_replace('/^0/', '98', phone_norm($s['whatsapp']))) ?>" dir="ltr"><?= e(fa($s['whatsapp'])) ?></a></li><?php endif ?>
        <?php if ($s['telegram']): ?><li><?= icon('telegram') ?>تلگرام: <a href="https://t.me/<?= e(ltrim($s['telegram'], '@')) ?>" dir="ltr"><?= e($s['telegram']) ?></a></li><?php endif ?>
        <?php if ($s['email']): ?><li><?= icon('chat') ?>ایمیل: <a href="mailto:<?= e($s['email']) ?>" dir="ltr"><?= e($s['email']) ?></a></li><?php endif ?>
        <?php if ($s['address']): ?><li><?= icon('pin') ?><?= e($s['address']) ?></li><?php endif ?>
        <?php if ($s['hours']): ?><li><?= icon('clock') ?><?= e($s['hours']) ?></li><?php endif ?>
      </ul>
      <?php if (!$s['phone'] && !$s['mobile'] && !$s['address']): ?><p class="muted">اطلاعات تماس به‌زودی اعلام می‌شود.</p><?php endif ?>
    <?php endif ?>
  </div>
</div>
