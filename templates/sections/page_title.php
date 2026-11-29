<?php /** Slim black title stripe under the header (e.g. Contact page). @var array $s */
$d = $s['data'];
if (trim((string)($d['heading'] ?? '')) === '') return; ?>
<section class="page-title" aria-labelledby="page-title-h">
    <div class="container page-title__inner">
        <div>
            <?php if (!empty($d['tagline'])): ?><p class="page-title__tagline"><?= e($d['tagline']) ?></p><?php endif; ?>
            <h1 class="page-title__heading" id="page-title-h"><?= e($d['heading']) ?></h1>
        </div>
        <?php if (!empty($d['text'])): ?><p class="page-title__text"><?= e($d['text']) ?></p><?php endif; ?>
    </div>
</section>
