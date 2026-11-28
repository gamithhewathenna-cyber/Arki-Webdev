<?php /** About page: "Our Story – Who We Are" (text, key figures, beliefs list; image on the right). @var array $s */
$d = $s['data'];
// Key figures: one per line, "750+ | Steelcase dealers worldwide"
$stats = [];
foreach (preg_split('/\R/', (string)($d['stats'] ?? '')) as $line) {
    [$num, $label] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
    if ($num !== '') $stats[] = [$num, $label];
}
$stats = array_slice($stats, 0, 4); ?>
<section class="section section-story">
    <div class="container story">
        <div class="story__text">
            <?php if (!empty($d['tagline'])): ?><p class="eyebrow eyebrow--sm"><?= e($d['tagline']) ?></p><?php endif; ?>
            <?php if (!empty($d['heading'])): ?><h2 class="heading heading--lg"><?= lines($d['heading']) ?></h2><?php endif; ?>
            <?php if (!empty($d['subheading'])): ?><p class="story__subheading"><?= e($d['subheading']) ?></p><?php endif; ?>
            <?php if (!empty($d['body'])): ?><div class="prose prose--muted prose--tight story__body"><?= paragraphs($d['body']) ?></div><?php endif; ?>

            <?php if ($stats): ?>
            <dl class="story-stats">
                <?php foreach ($stats as [$num, $label]): ?>
                <div class="story-stats__item"><dt class="story-stats__num"><?= e($num) ?></dt><dd class="story-stats__label"><?= e($label) ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <?php endif; ?>

            <?php if (!empty($s['items'])): ?>
            <?php if (!empty($d['beliefs_heading'])): ?><h3 class="story__list-title"><?= e($d['beliefs_heading']) ?></h3><?php endif; ?>
            <ul class="beliefs">
                <?php foreach ($s['items'] as $it): $b = $it['data']; ?>
                <li class="beliefs__item">
                    <span class="beliefs__icon"><?= icon('check-circle') ?></span>
                    <div>
                        <p class="beliefs__title"><?= e($b['title'] ?? '') ?></p>
                        <?php if (!empty($b['text'])): ?><p class="beliefs__text"><?= e($b['text']) ?></p><?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
        <?php if (!empty($d['image'])): ?>
        <figure class="story__media media"><?= picture($d['image'], (string)($d['image_alt'] ?? '')) ?></figure>
        <?php endif; ?>
    </div>
</section>
