<?php
/**
 * PHPMailer wrapper — uses bundled SMTP config
 * Requires: vendor/phpmailer/PHPMailer.php (see install instructions)
 */

class Mailer {
    private static function make(): object {
        // We use a minimal SMTP client so we don't need the full Composer setup.
        // Replace with PHPMailer when available via Composer.
        return new class {
            public string $Host       = SMTP_HOST;
            public int    $Port       = SMTP_PORT;
            public string $SMTPSecure = SMTP_SECURE;
            public string $Username   = SMTP_USER;
            public string $Password   = SMTP_PASS;
            public string $FromEmail  = SMTP_FROM;
            public string $FromName   = SMTP_FROM_NAME;
            public string $ErrorInfo  = '';
            private array $to         = [];
            private string $subject   = '';
            private string $body      = '';
            private string $altBody   = '';

            public function addAddress(string $email, string $name = ''): void {
                $this->to[] = [$email, $name];
            }
            public function setFrom(string $email, string $name): void {
                $this->FromEmail = $email;
                $this->FromName  = $name;
            }
            public function subject(string $s): void { $this->subject = $s; }
            public function body(string $b): void    { $this->body    = $b; }
            public function altBody(string $b): void { $this->altBody = $b; }

            public function send(): bool {
                if (!$this->to) return false;
                [$toEmail, $toName] = $this->to[0];
                $headers  = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=utf-8\r\n";
                $headers .= "From: {$this->FromName} <{$this->FromEmail}>\r\n";
                $headers .= "Reply-To: {$this->FromEmail}\r\n";
                $headers .= "X-Mailer: UPExams/1.0\r\n";
                // Attempt native mail() — replace with PHPMailer for full SMTP
                return @mail($toEmail, $this->subject, $this->body, $headers);
            }
        };
    }

    /** Send email verification link */
    public static function sendVerification(string $email, string $name, string $token): bool {
        $link = url('verify-email.php?token=' . $token);
        $body = self::template(
            'Email Verification',
            "Hi {$name},",
            "Please click the button below to verify your email address and activate your account.",
            $link, 'Verify Email'
        );
        $mail = self::make();
        $mail->addAddress($email, $name);
        $mail->subject('Verify your UP Exams account');
        $mail->body($body);
        return $mail->send();
    }

    /** Send password reset link */
    public static function sendPasswordReset(string $email, string $name, string $token): bool {
        $link = url('reset-password.php?token=' . $token);
        $body = self::template(
            'Password Reset',
            "Hi {$name},",
            "You requested a password reset. Click below to create a new password. This link expires in 1 hour.",
            $link, 'Reset Password'
        );
        $mail = self::make();
        $mail->addAddress($email, $name);
        $mail->subject('Reset your UP Exams password');
        $mail->body($body);
        return $mail->send();
    }

    /** Send test result notification */
    public static function sendResultNotification(string $email, string $name, array $result): bool {
        $body = self::template(
            'Test Result',
            "Hi {$name},",
            "You scored <strong>{$result['score']}/{$result['total_marks']}</strong> in your recent mock test.
             Correct: {$result['correct']} | Wrong: {$result['wrong']} | Accuracy: {$result['accuracy']}%",
            url('result.php?id=' . $result['attempt_id']), 'View Detailed Analysis'
        );
        $mail = self::make();
        $mail->addAddress($email, $name);
        $mail->subject('Your Mock Test Result - UP Exams');
        $mail->body($body);
        return $mail->send();
    }

    /** HTML email template */
    private static function template(string $title, string $greeting, string $body, string $btnLink, string $btnText): string {
        return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>{$title}</title></head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:40px 0;">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);">
        <tr>
          <td style="background:linear-gradient(135deg,#7c3aed,#4f46e5);padding:32px 40px;text-align:center;">
            <h1 style="color:#fff;margin:0;font-size:24px;font-weight:700;">UP Exams</h1>
            <p style="color:#c4b5fd;margin:6px 0 0;font-size:13px;">India's Best Mock Test Platform</p>
          </td>
        </tr>
        <tr>
          <td style="padding:40px;">
            <p style="color:#374151;font-size:16px;margin:0 0 12px;">{$greeting}</p>
            <p style="color:#6b7280;font-size:15px;line-height:1.7;margin:0 0 28px;">{$body}</p>
            <div style="text-align:center;margin:32px 0;">
              <a href="{$btnLink}" style="background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;text-decoration:none;padding:14px 36px;border-radius:8px;font-size:15px;font-weight:600;display:inline-block;">{$btnText}</a>
            </div>
            <p style="color:#9ca3af;font-size:13px;margin:0;">If you didn't request this, ignore this email. Link expires in 1 hour.</p>
          </td>
        </tr>
        <tr>
          <td style="background:#f9fafb;padding:20px 40px;border-top:1px solid #e5e7eb;text-align:center;">
            <p style="color:#9ca3af;font-size:12px;margin:0;">© 2024 UP Exams. All rights reserved.</p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
    }
}
