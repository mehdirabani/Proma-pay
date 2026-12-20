<header class="service-workspace__heading">
  <a class="service-workspace__back" href="<?= e(url($backRoute)) ?>">
    <i data-feather="arrow-right" aria-hidden="true"></i>
    <?= e($backLabel) ?>
  </a>
  <h1><?= e($pageHeading ?? $title) ?></h1>
  <?php if (!empty($pageDescription)): ?><p><?= e($pageDescription) ?></p><?php endif; ?>
</header>
