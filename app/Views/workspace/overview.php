<section class="overview-hero" aria-labelledby="overview-title">
  <div class="overview-copy">
    <p class="space-kicker"><span></span><?= e($spaceName) ?></p>
    <h1 id="overview-title"><?= e($heading) ?> <em><?= e($accent) ?></em></h1>
    <p><?= e($intro) ?></p>
    <a class="space-cta" href="<?= route($actionRoute) ?>"><?= e($actionLabel) ?>
      <svg aria-hidden="true"><use href="public/stitch/assets/icons.svg#arrow-right"></use></svg>
    </a>
  </div>
  <figure class="overview-image"><img src="public/stitch/assets/images/<?= e($photo) ?>" alt="<?= e($photoAlt) ?>"></figure>
</section>
<dl class="space-metrics">
<?php foreach ($metrics as $label => $value): ?>
  <div><dt><?= e($label) ?></dt><dd><?= e((string)$value) ?></dd></div>
<?php endforeach; ?>
</dl>
<section class="space-tools" aria-labelledby="tools-title">
  <h2 id="tools-title"><?= e($toolsTitle) ?></h2>
  <div class="tools-grid">
  <?php foreach ($cards as [$key, $name, $description, $image]): ?>
    <a class="tool-tile" href="<?= route($key) ?>">
      <img src="public/stitch/assets/images/<?= e($image) ?>" alt="" loading="lazy">
      <div class="tool-title"><h3><?= e($name) ?></h3><svg aria-hidden="true"><use href="public/stitch/assets/icons.svg#arrow-up-right"></use></svg></div>
      <p><?= e($description) ?></p>
    </a>
  <?php endforeach; ?>
  </div>
</section>
