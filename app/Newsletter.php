<?php
/**
 * "Get Our Ideas In Your Inbox" sign-ups. Saved in newsletter_subscribers and
 * listed in CMS → Marketing → Subscribers (no emails are sent from here).
 */
declare(strict_types=1);

final class Newsletter
{
    private const SESSION_KEY = '_newsletter';

    /** Process a sign-up POST and redirect back to the form. */
    public static function handle(string $source): void
    {
        csrf_verify();
        // back to the same page (always a path on this site, never "//other-site")
        $back = '/' . ltrim((string)strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '#'), '/\\') . '#newsletter';

        if (trim((string)($_POST['website'] ?? '')) !== '') { // spam trap
            $_SESSION[self::SESSION_KEY] = ['ok' => true];
            redirect($back);
        }
        $email = mb_strtolower(mb_substr(trim((string)($_POST['email'] ?? '')), 0, 190));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION[self::SESSION_KEY] = ['error' => 'Please enter a valid email address.', 'email' => $email];
            redirect($back);
        }
        if (!throttle_allowed('newsletter', 5, 30)) {
            $_SESSION[self::SESSION_KEY] = ['error' => 'Too many sign-ups from this connection. Please try again later.', 'email' => $email];
            redirect($back);
        }
        throttle_hit('newsletter');
        Database::run(
            'INSERT IGNORE INTO newsletter_subscribers (email, source, ip, created_at) VALUES (?, ?, ?, NOW())',
            [$email, mb_substr($source, 0, 60), client_ip()]
        );
        $_SESSION[self::SESSION_KEY] = ['ok' => true];
        redirect($back);
    }

    /** Result of the last sign-up (shown once). */
    public static function state(): array
    {
        $s = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);
        return $s;
    }
}
