<?php

/**
 * Mail Helper Functions
 * Provides email functionality with fallback handling
 */

/**
 * Send email with fallback handling
 * 
 * @param string $to Recipient email
 * @param string $name Recipient name
 * @param string $subject Email subject
 * @param string $message Email message
 * @return bool Success status
 */
function sendMailSafe($to, $name, $subject, $message)
{
    try {
        // Check if the original sendMail function exists
        if (function_exists('sendMail')) {
            return sendMail($to, $name, $subject, $message);
        }
        
        // Fallback to PHP's built-in mail function
        if (function_exists('mail')) {
            $headers = [
                'From: ' . ($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@localhost'),
                'Reply-To: ' . ($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@localhost'),
                'Content-Type: text/plain; charset=UTF-8',
                'X-Mailer: PHP/' . phpversion()
            ];
            
            return mail($to, $subject, $message, implode("\r\n", $headers));
        }
        
        // Log email for manual processing
        error_log("Email to {$to}: Subject: {$subject} | Message: {$message}");
        return false;
        
    } catch (Exception $e) {
        error_log("Mail error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if email functionality is available
 * 
 * @return bool
 */
function isMailAvailable()
{
    return function_exists('sendMail') || function_exists('mail');
}

/**
 * Get mail configuration status
 * 
 * @return array
 */
function getMailStatus()
{
    return [
        'sendMail_available' => function_exists('sendMail'),
        'php_mail_available' => function_exists('mail'),
        'mail_configured' => !empty($_ENV['MAIL_FROM_ADDRESS']),
        'recommended_action' => !function_exists('sendMail') ? 'Configure mail/mailler.php' : 'OK'
    ];
}
?>
