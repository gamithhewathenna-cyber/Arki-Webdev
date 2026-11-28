<?php /** Homepage image gallery – on hover the image darkens a little and its title/text slide up. @var array $s */ if (empty($s['items'])) return; ?>
<section class="section section-gallery" aria-label="Gallery">
    <div class="container">
        <div class="gallery-grid">
            <?php foreach ($s['items'] as $it): $d = $it['data']; $tag = !empty($d['url']) ? 'a' : 'figure';
                $title = trim((string)($d['title'] ?? ''));
                $text  = trim((string)($d['text'] ?? '')); ?>
            <<?= $tag ?> class="gallery-grid__item media" data-gallery-live<?= $tag === 'a' ? ' href="' . e(safe_url($d['url'])) . '"' . link_attrs($d['url']) : '' ?>>
                <?= picture($d['image'] ?? '', (string)($d['alt'] ?? '')) ?>
                <?php if ($title !== '' || $text !== ''): ?>
                <<?= $tag === 'a' ? 'span' : 'figcaption' ?> class="gallery-grid__caption">
                    <?php if ($title !== ''): ?><span class="gallery-grid__title"><?= e($title) ?></span><?php endif; ?>
                    <?php if ($text !== ''): ?><span class="gallery-grid__text"><?= e($text) ?></span><?php endif; ?>
                </<?= $tag === 'a' ? 'span' : 'figcaption' ?>>
                <?php endif; ?>
            </<?= $tag ?>>
            <?php endforeach; ?>
        </div>
    </div>
</section>
