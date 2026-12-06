<?php
/**
 * VELTREX branded email layout.
 * Expects: $title, $bodyHtml, $ctaLabel, $ctaUrl, $preheader, $brand, $site, $logoUrl
 */
declare(strict_types=1);

$purple = '#8B35FF';
$neon   = '#B45CFF';
$bg     = '#08080D';
$panel  = '#11111B';
$text   = '#FFFFFF';
$muted  = '#A3A3B5';
$year   = date('Y');

$cta = '';
if (!empty($ctaLabel) && !empty($ctaUrl)) {
    $cta = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0;"><tr><td '
        . 'style="background:linear-gradient(90deg,' . $purple . ',' . $neon . ');border-radius:8px;">'
        . '<a href="' . htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8') . '" '
        . 'style="display:inline-block;padding:14px 28px;color:#fff;text-decoration:none;font-weight:700;font-size:15px;">'
        . htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8') . '</a></td></tr></table>';
}
$pre = !empty($preheader) ? '<div style="display:none;max-height:0;overflow:hidden;opacity:0;">' . htmlspecialchars($preheader, ENT_QUOTES, 'UTF-8') . '</div>' : '';

ob_start();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:<?= $bg ?>;font-family:Arial,Helvetica,sans-serif;">
<?= $pre ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:<?= $bg ?>;padding:24px 0;"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:<?= $panel ?>;border:1px solid #23233a;border-radius:14px;overflow:hidden;">
<tr><td style="background:linear-gradient(90deg,<?= $purple ?>,<?= $neon ?>);padding:2px;"></td></tr>
<tr><td align="center" style="padding:28px 28px 8px;">
<img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($brand, ENT_QUOTES, 'UTF-8') ?>" width="72" height="72" style="display:block;border-radius:12px;">
<div style="color:<?= $text ?>;font-size:20px;font-weight:800;letter-spacing:2px;margin-top:12px;"><?= htmlspecialchars($brand, ENT_QUOTES, 'UTF-8') ?></div>
<div style="color:<?= $muted ?>;font-size:11px;letter-spacing:3px;text-transform:uppercase;margin-top:4px;">ONE TEAM. ONE VISION. ONE GOAL.</div>
</td></tr>
<tr><td style="padding:20px 32px 8px;color:<?= $text ?>;font-size:22px;font-weight:700;"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></td></tr>
<tr><td style="padding:8px 32px 24px;color:<?= $muted ?>;font-size:15px;line-height:1.65;"><?= $bodyHtml ?><?= $cta ?></td></tr>
<tr><td style="padding:20px 32px;border-top:1px solid #23233a;color:<?= $muted ?>;font-size:12px;line-height:1.6;">
&copy; <?= $year ?> <?= htmlspecialchars($brand, ENT_QUOTES, 'UTF-8') ?>. All rights reserved.<br>You received this email because of activity on our platform.
</td></tr></table></td></tr></table></body></html><?php
return ob_get_clean();
