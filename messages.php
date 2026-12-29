<?php
namespace ProgramadorWeb\Umbral;
defined('ABSPATH') || exit;

function language(): string {
    $lang = strtolower(substr(determine_locale(), 0, 2));
    return in_array($lang, ['es', 'ca'], true) ? $lang : 'en';
}

function message(string $key): string {
    return match ($key) {
        'comments' => __('Guest comments', 'umbral-anti-spam'),
        'registration' => __('Public registration', 'umbral-anti-spam'),
        'recovery' => __('Password reset requests', 'umbral-anti-spam'),
        'contact' => 'Contact Form 7',
        'failed' => __('Please complete the Umbral check again before submitting the form.', 'umbral-anti-spam'),
        'saved' => __('Settings saved.', 'umbral-anti-spam'),
        'invalid' => __('No changes were saved. Check your keys, HTTPS address and selected forms.', 'umbral-anti-spam'),
        'setup' => __('Create a free key pair for each section you want to protect. Use this site address in your Umbral account.', 'umbral-anti-spam'),
        'https' => __('Set the site address to HTTPS.', 'umbral-anti-spam'),
        'keys' => __('Get free keys', 'umbral-anti-spam'),
        'privacy' => __('Umbral privacy notice', 'umbral-anti-spam'),
        'data' => __('On protected forms, Umbral loads a challenge in the browser. Your server sends Umbral the keys and a single-use token to verify it. Failed checks block the submission.', 'umbral-anti-spam'),
        'keep' => __('Leave a saved private key blank to keep it. To remove both keys, uncheck the box and clear both fields.', 'umbral-anti-spam'),
        'protect' => __('Enable protection', 'umbral-anti-spam'),
        'public' => __('Public key', 'umbral-anti-spam'),
        'secret' => __('Private key', 'umbral-anti-spam'),
        'stored' => __('Key saved', 'umbral-anti-spam'),
        'demo' => __('Try the CAPTCHA', 'umbral-anti-spam'),
        'forms' => __('Choose which forms to protect', 'umbral-anti-spam'),
        'settings' => __('Settings', 'umbral-anti-spam'),
        'all_cf' => __('Applies to all Contact Form 7 forms.', 'umbral-anti-spam'),
        'unavailable' => __('Unavailable on Multisite', 'umbral-anti-spam'),
        'pro' => __('Umbral Pro (optional)', 'umbral-anti-spam'),
        'license' => __('Buy or manage a licence', 'umbral-anti-spam'),
        'plans' => __('Compare plans and pricing', 'umbral-anti-spam'),
        'pro_info' => __('All form checks are free. Pro adds network risk signals for one domain, with manual monthly renewal. It requires a separate PHP client on your server.', 'umbral-anti-spam'),
        'pro_flow' => __('In your Umbral account, choose the domain and request validation before paying.', 'umbral-anti-spam'),
        'salt' => __('Private keys are encrypted with your WordPress authentication salt. If you change it, enter the keys again.', 'umbral-anti-spam'),
        'help' => __('How to manage keys and visitor data', 'umbral-anti-spam'),
        'setup_p' => __('Free CAPTCHA', 'umbral-anti-spam'),
        default => '',
    };
}
