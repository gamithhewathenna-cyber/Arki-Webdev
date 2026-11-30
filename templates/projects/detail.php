<?php
/**
 * Project page: hero photo with title, intro + facts, photo gallery, FAQs, call to action.
 * @var array $p project (ProjectRepository::detail)  @var array $labels Projects Page texts  @var array|null $cta
 */
$t = static fn(string $k, string $default) => trim((string)($labels[$k] ?? '')) ?: $default;
$paras = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', (string)$p['summary']))));
?>
<section class="project-hero">
    <div class="project-hero__bg"><?= picture($p['hero_image'], (string)(($p['image_alt'] ?? '') ?: $p['name']), ['eager' => true]) ?></div>
    <div class="container project-hero__inner">
        <?php if (!empty($p['eyebrow']) || !empty($p['location'])): ?>
        <p class="project-hero__eyebrow"><?= e(implode(' · ', array_filter([(string)$p['eyebrow'], (string)$p['location']]))) ?></p>
        <?php endif; ?>
        <h1 class="project-hero__title"><?= lines($p['hero_title']) ?></h1>
        <?php if ($p['hero_text'] !== ''): ?><p class="project-hero__text"><?= e($p['hero_text']) ?></p><?php endif; ?>
    </div>
</section>

<?php if ($p['intro'] !== '' || $paras || $p['facts'] || $p['product_count']): ?>
<section class="section project-about">
    <div class="container project-about__inner">
        <div class="project-about__text">
            <?php if ($p['intro'] !== ''): ?><p class="project-about__lead"><?= nl2br(e($p['intro']), false) ?></p><?php endif; ?>
            <?php foreach ($paras as $para): ?><p><?= nl2br(e($para), false) ?></p><?php endforeach; ?>
        </div>
        <?php if ($p['facts'] || $p['product_count']): ?>
        <aside class="project-facts" aria-label="Project details">
            <?php if ($p['facts']): ?>
            <dl class="project-facts__list">
                <?php foreach ($p['facts'] as [$label, $values]): ?>
                <div class="project-facts__row">
                    <dt><?= e($label) ?></dt>
                    <dd><?php if (count($values) > 1): ?><ul><?php foreach ($values as $v): ?><li><?= e($v) ?></li><?php endforeach; ?></ul><?php else: ?><?= e($values[0] ?? '') ?><?php endif; ?></dd>
                </div>
                <?php endforeach; ?>
            </dl>
            <?php endif; ?>
            <?php if ($p['product_count']): ?>
            <a class="btn btn--dark btn--sm project-facts__btn" href="<?= e(listing_url('store', ['project' => $p['slug']])) ?>"><?= e($t('detail_products_label', 'View Products Used')) ?></a>
            <?php endif; ?>
        </aside>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($p['images']): ?>
<section class="project-gallery" aria-label="Project photos">
    <div class="container">
        <ul class="project-gallery__grid">
            <?php foreach ($p['images'] as $img): ?>
            <li class="project-gallery__item media"><?= picture($img['path'], (string)(($img['alt'] ?? '') ?: $p['name'])) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if ($p['faqs']): ?>
<section class="section project-faq" aria-labelledby="faq-title">
    <div class="container">
        <header class="project-faq__head">
            <p class="eyebrow eyebrow--sm"><?= e($t('detail_faq_tagline', 'FAQs')) ?></p>
            <h2 class="heading heading--lg" id="faq-title"><?= e($t('detail_faq_heading', 'Frequently Asked Questions')) ?></h2>
        </header>
        <div class="project-faq__list">
            <?php foreach ($p['faqs'] as $i => $f): ?>
            <details class="faq"<?= $i === 0 ? ' open' : '' ?>>
                <summary class="faq__q"><?= e($f['q']) ?></summary>
                <?php if ($f['a'] !== ''): ?><div class="faq__a"><?= paragraphs($f['a']) ?></div><?php endif; ?>
            </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<p class="project-back container"><a class="text-link text-link--xs" href="<?= e(url('projects/')) ?>">← <?= e($t('detail_back_label', 'Back to all projects')) ?></a></p>

<?php if ($cta) render('sections/cta', ['s' => $cta]); ?>
