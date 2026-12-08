<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($subject); ?></title>
</head>
<body style="margin:0;padding:0;background:#F2E9DE;color:#2a2622;font-family:Helvetica,Arial,sans-serif;font-size:16px;line-height:1.6;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F2E9DE;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="padding:0 8px 20px;font-family:Georgia,'Times New Roman',serif;font-size:22px;color:#000;">
                            <a href="<?php echo esc_url($siteUrl); ?>" style="color:#000;text-decoration:none;"><?php echo esc_html($siteName); ?></a>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border-radius:8px;padding:32px;">
                            <?php echo $content; ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 8px 0;font-size:12px;color:#7a716a;">
                            <?php echo esc_html($siteName); ?> &middot; <a href="<?php echo esc_url($siteUrl); ?>" style="color:#7a716a;"><?php echo esc_html(preg_replace('#^https?://#', '', untrailingslashit($siteUrl))); ?></a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
