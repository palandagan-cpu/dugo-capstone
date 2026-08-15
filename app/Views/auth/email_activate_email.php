<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Activate Your DUGO Account</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8f9fa; margin: 0; padding: 40px 0;">
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" style="width: 100%; max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <tr>
            <td style="background-color: #dc3545; padding: 30px; text-align: center;">
                <h1 style="color: #ffffff; margin: 0; font-size: 24px; letter-spacing: 2px;">DUGO</h1>
                <p style="color: #ffffff; margin: 5px 0 0 0; font-size: 14px; opacity: 0.9;">Red Cross &bull; Camarines Sur</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 40px 30px;">
                <h2 style="margin-top: 0; color: #212529; font-size: 20px;">Verify your email address</h2>
                <p style="color: #6c757d; font-size: 16px; line-height: 1.5; margin-bottom: 30px;">
                    Thank you for registering with DUGO! Please use the verification code below to activate your account and complete your registration.
                </p>
                
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" style="margin: 0 auto;">
                    <tr>
                        <td style="border-radius: 8px; background-color: #f8f9fa; border: 1px solid #e9ecef; text-align: center; padding: 20px 40px;">
                            <span style="display: block; font-size: 14px; color: #6c757d; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px; font-weight: bold;">Your Verification Code</span>
                            <span style="font-family: monospace; font-size: 36px; font-weight: bold; color: #dc3545; letter-spacing: 4px;"><?= esc($code) ?></span>
                        </td>
                    </tr>
                </table>
                
                <p style="color: #6c757d; font-size: 14px; line-height: 1.5; margin-top: 40px; margin-bottom: 10px;">
                    <strong>Security details:</strong>
                </p>
                <div style="background-color: #f8f9fa; padding: 15px; border-radius: 6px; font-size: 13px; color: #6c757d; line-height: 1.6;">
                    <strong>Email:</strong> <?= esc($user->email) ?><br>
                    <strong>Time:</strong> <?= esc($date) ?><br>
                    <strong>IP Address:</strong> <?= esc($ipAddress) ?><br>
                    <strong>Device:</strong> <?= esc($userAgent) ?>
                </div>
                
                <p style="color: #adb5bd; font-size: 12px; line-height: 1.5; margin-top: 30px; margin-bottom: 0;">
                    If you did not register for an account, please ignore this email.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef;">
                <p style="margin: 0; color: #adb5bd; font-size: 12px;">
                    &copy; <?= date('Y') ?> DUGO Network. All rights reserved.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
