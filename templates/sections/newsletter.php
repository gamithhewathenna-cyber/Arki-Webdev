<?php /** "Get Our Ideas In Your Inbox" – email sign-up band (handled by Newsletter::handle). @var array $s */
$d = $s['data'];
$state = Newsletter::state(); ?>
<section class="newsletter" id="newsletter" aria-labelledby="newsletter-title">
    <div class="container newsletter__inner">
        <div class="newsletter__copy">
            <h2 class="newsletter__title" id="newsletter-title"><?= e(($d['heading'] ?? '') ?: 'Get Our Ideas In Your Inbox') ?></h2>
            <?php if (!empty($d['body'])): ?><div class="newsletter__text"><?= paragraphs($d['body']) ?></div><?php endif; ?>
        </div>
        <?php if (!empty($state['ok'])): ?>
        <p class="newsletter__done" role="status"><?= e(($d['success'] ?? '') ?: 'Thank you - you’re on the list.') ?></p>
        <?php else: ?>
        <form class="newsletter__form" method="post" action="#newsletter" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="newsletter_form" value="1">
            <div class="cf-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <label class="sr-only" for="nl-email">Email address</label>
            <input class="newsletter__input" id="nl-email" name="email" type="email" required maxlength="190" autocomplete="email"
                   placeholder="<?= e(($d['placeholder'] ?? '') ?: 'Email Address') ?>" value="<?= e((string)($state['email'] ?? '')) ?>"<?= !empty($state['error']) ? ' aria-invalid="true" aria-describedby="nl-error"' : '' ?>>
            <button class="newsletter__btn" type="submit"><?= e(($d['button_label'] ?? '') ?: 'Subscribe') ?></button>
            <?php if (!empty($state['error'])): ?><p class="newsletter__error" id="nl-error" role="alert"><?= e($state['error']) ?></p><?php endif; ?>
        </form>
        <?php endif; ?>
    </div>
</section>
