<?php
/**
 * Mailer Helper
 * Send emails using PHPMailer with Gmail SMTP
 * 
 * Requires PHPMailer library to be installed via Composer:
 * composer require phpmailer/phpmailer
 * 
 * Or manual include from vendor folder
 */

class Mailer {
    private static $errors = [];
    private static $phpmailerLoaded = null;
    
    /**
     * Check if PHPMailer is available
     */
    private static function isPhpMailerAvailable() {
        if (self::$phpmailerLoaded === null) {
            // Check for Composer autoload
            if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
                require_once ROOT_PATH . '/vendor/autoload.php';
                self::$phpmailerLoaded = class_exists('PHPMailer\PHPMailer\PHPMailer');
            } else {
                self::$phpmailerLoaded = false;
            }
        }
        return self::$phpmailerLoaded;
    }
    
    /**
     * Send email
     * 
     * @param string $to Recipient email
     * @param string $toName Recipient name
     * @param string $subject Email subject
     * @param string $body Email body (HTML)
     * @param bool $isHtml Is HTML email
     * @return bool
     */
    public static function send($to, $toName, $subject, $body, $isHtml = true) {
        if (!defined('EMAIL_ENABLED') || !EMAIL_ENABLED) {
            return true; // Silently succeed if email disabled
        }
        
        if (self::isPhpMailerAvailable()) {
            return self::sendWithPhpMailer($to, $toName, $subject, $body, $isHtml);
        } else {
            return self::sendWithNativeMail($to, $toName, $subject, $body, $isHtml);
        }
    }
    
    /**
     * Send email using PHPMailer
     */
    private static function sendWithPhpMailer($to, $toName, $subject, $body, $isHtml) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            if (defined('EMAIL_DEBUG') && EMAIL_DEBUG) {
                $mail->SMTPDebug = \PHPMailer\PHPMailer\SMTP::DEBUG_SERVER;
            }
            
            $mail->isSMTP();
            $mail->Host       = defined('EMAIL_HOST') ? EMAIL_HOST : 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = defined('EMAIL_USERNAME') ? EMAIL_USERNAME : '';
            $mail->Password   = defined('EMAIL_PASSWORD') ? EMAIL_PASSWORD : '';
            $mail->SMTPSecure = defined('EMAIL_ENCRYPTION') && EMAIL_ENCRYPTION === 'ssl' 
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS 
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = defined('EMAIL_PORT') ? EMAIL_PORT : 587;
            
            // Character encoding
            $mail->CharSet = 'UTF-8';
            
            // Recipients
            $mail->setFrom(
                defined('EMAIL_FROM') ? EMAIL_FROM : (defined('EMAIL_USERNAME') ? EMAIL_USERNAME : ''),
                defined('EMAIL_FROM_NAME') ? EMAIL_FROM_NAME : 'SIMBIM'
            );
            $mail->addAddress($to, $toName);
            
            // Reply-to
            if (defined('EMAIL_REPLY_TO') && EMAIL_REPLY_TO) {
                $mail->addReplyTo(EMAIL_REPLY_TO);
            }
            
            // Content
            $mail->isHTML($isHtml);
            $mail->Subject = $subject;
            $mail->Body    = self::wrapInTemplate($subject, $body);
            $mail->AltBody = strip_tags($body);
            
            $result = $mail->send();
            
            if ($result) {
                error_log("Email sent successfully to: {$to}");
            }
            
            return $result;
        } catch (\Exception $e) {
            self::$errors[] = $e->getMessage();
            error_log("Mailer Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email using PHP native mail()
     */
    private static function sendWithNativeMail($to, $toName, $subject, $body, $isHtml) {
        try {
            $headers = [];
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = $isHtml ? 'Content-type: text/html; charset=UTF-8' : 'Content-type: text/plain; charset=UTF-8';
            $headers[] = 'From: ' . (defined('EMAIL_FROM_NAME') ? EMAIL_FROM_NAME : 'SIMBIM') . 
                         ' <' . (defined('EMAIL_FROM') ? EMAIL_FROM : 'noreply@simbim.local') . '>';
            $headers[] = 'Reply-To: ' . (defined('EMAIL_FROM') ? EMAIL_FROM : 'noreply@simbim.local');
            $headers[] = 'X-Mailer: PHP/' . phpversion();
            
            $fullBody = self::wrapInTemplate($subject, $body);
            
            $result = @mail($to, $subject, $fullBody, implode("\r\n", $headers));
            
            if (!$result) {
                self::$errors[] = 'Failed to send email using mail()';
                error_log("Mailer: Failed to send email to {$to}");
            }
            
            return $result;
        } catch (\Exception $e) {
            self::$errors[] = $e->getMessage();
            error_log("Mailer error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Wrap content in email template
     */
    private static function wrapInTemplate($subject, $body) {
        return self::getEmailTemplate($subject, $body);
    }
    
    /**
     * Get HTML email template
     */
    public static function getEmailTemplate($title, $content) {
        $appName = defined('APP_NAME') ? APP_NAME : 'SIMBIM';
        $appUrl = defined('APP_URL') ? APP_URL : '#';
        $year = date('Y');
        
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4;">
    <table role="presentation" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td align="center" style="padding: 40px 0;">
                <table role="presentation" style="width: 600px; border-collapse: collapse; background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #2196F3, #1976D2); padding: 30px; text-align: center; border-radius: 8px 8px 0 0;">
                            <h1 style="color: white; margin: 0; font-size: 28px;">{$appName}</h1>
                            <p style="color: rgba(255,255,255,0.9); margin: 5px 0 0 0; font-size: 14px;">Sistem Informasi Bimbingan</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px 30px;">
                            <h2 style="color: #333; margin: 0 0 20px 0; font-size: 22px;">{$title}</h2>
                            <div style="color: #555; font-size: 15px; line-height: 1.6;">
                                {$content}
                            </div>
                            
                            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                                <a href="{$appUrl}" style="display: inline-block; padding: 12px 30px; background: #2196F3; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;">
                                    Buka {$appName}
                                </a>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background: #f8f9fa; padding: 20px 30px; text-align: center; border-radius: 0 0 8px 8px;">
                            <p style="color: #666; font-size: 12px; margin: 0;">
                                &copy; {$year} {$appName}. All rights reserved.
                            </p>
                            <p style="color: #999; font-size: 11px; margin: 10px 0 0 0;">
                                Email ini dikirim secara otomatis, mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
    
    /**
     * Get errors
     */
    public static function getErrors() {
        return self::$errors;
    }
    
    /**
     * Get last error
     */
    public static function getLastError() {
        return end(self::$errors) ?: null;
    }
    
    /**
     * Test email connection (only works with PHPMailer)
     */
    public static function testConnection() {
        if (!defined('EMAIL_ENABLED') || !EMAIL_ENABLED) {
            return ['success' => false, 'message' => 'Email is not enabled'];
        }
        
        if (!self::isPhpMailerAvailable()) {
            return ['success' => false, 'message' => 'PHPMailer is not installed'];
        }
        
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = defined('EMAIL_HOST') ? EMAIL_HOST : 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = defined('EMAIL_USERNAME') ? EMAIL_USERNAME : '';
            $mail->Password   = defined('EMAIL_PASSWORD') ? EMAIL_PASSWORD : '';
            $mail->SMTPSecure = defined('EMAIL_ENCRYPTION') && EMAIL_ENCRYPTION === 'ssl' 
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS 
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = defined('EMAIL_PORT') ? EMAIL_PORT : 587;
            
            // Try to connect
            if ($mail->smtpConnect()) {
                $mail->smtpClose();
                return ['success' => true, 'message' => 'SMTP connection successful'];
            }
            
            return ['success' => false, 'message' => 'Failed to connect to SMTP server'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
