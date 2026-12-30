<?php

namespace App\Traits;

use App\Services\AzureEmailService;
use Illuminate\Support\Facades\Log;

trait SendsEmail
{
    /**
     * Azure Email Service instance
     */
    protected $azureEmailService;

    /**
     * Initialize Azure Email Service
     *
     * @param int $configId
     * @return AzureEmailService
     */
    protected function getAzureEmailService(int $configId = 3): AzureEmailService
    {
        if (!$this->azureEmailService) {
            $this->azureEmailService = new AzureEmailService($configId);
        }

        return $this->azureEmailService;
    }

    /**
     * Send email using Azure Email Service with view template
     *
     * @param string $viewTemplate - View template path
     * @param array $mailData - Data to pass to the view
     * @param string|array $recipients - Email recipients
     * @param string $subject - Email subject
     * @param string|array|null $cc - CC recipients (optional)
     * @param string|array|null $bcc - BCC recipients (optional)
     * @param array $attachments - Email attachments (optional)
     * @param int $configId - Azure config ID (optional, default: 2)
     * @return array - Result from Azure Email Service
     */
    protected function sendEmailWithTemplate(
        string $viewTemplate,
        array $mailData,
        $recipients,
        string $subject,
        $cc = null,
        $bcc = null,
        array $attachments = [],
        int $configId = 3
    ): array {
        try {
            $isProduction  = app()->environment('production');
            $allowDevEmail = (bool) env('ENABLE_DEV_EMAIL', false);

            if (!$isProduction && !$allowDevEmail) {
                $targetStr = is_array($recipients) ? implode(';', $recipients) : (string) $recipients;
                Log::info("AzureEmailService [DEV/LOCAL]: Pengiriman email template [{$viewTemplate}] dilewati pada lingkungan " . app()->environment() . " ke [{$targetStr}]. Tambahkan ENABLE_DEV_EMAIL=true di .env jika ingin mengirim email sungguhan.");
                return [
                    'success' => true,
                    'message' => 'Email sending skipped in non-production environment (set ENABLE_DEV_EMAIL=true in .env to send real emails).',
                ];
            }

            $azureService = $this->getAzureEmailService($configId);
            $body = view($viewTemplate, $mailData)->render();

            $emailData = [
                'to' => $recipients,
                'subject' => $subject,
                'body' => $body,
                'cc' => $cc ?? [],
                'bcc' => $bcc ?? [],
                'is_html' => true,
                'attachments' => $attachments
            ];

            $result = $azureService->sendEmail($emailData);

            // Log successful email sending
            if ($result['success']) {
                Log::info('Email sent successfully via trait', [
                    'template' => $viewTemplate,
                    'recipients' => $recipients,
                    'subject' => $subject
                ]);
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('Trait - Email sending failed: ' . $e->getMessage(), [
                'template' => $viewTemplate,
                'recipients' => $recipients,
                'subject' => $subject,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => 'Email sending failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Pilih transport otomatis: ada lampiran → Graph (SendsEmail),
     * tanpa lampiran → Power Automate.
     */
    protected function sendEmailAuto(
        $recipients,
        string $subject,
        string $body,
        $cc = null,
        array $attachments = []
    ): array {
        if (!empty($attachments)) {
            return $this->sendSimpleEmail($recipients, $subject, $body, true, $cc, null, $attachments);
        }

        $result = $this->sendEmailViaPowerAutomate($recipients, $subject, $body, $cc);

        return [
            'success' => ($result['status'] ?? null) === 'success',
            'message' => $result['message'] ?? '',
        ];
    }

    /**
     * Parse and normalize email recipients from array, JSON string, or separated string.
     *
     * @param mixed $recipients
     * @return array
     */
    public function normalizeEmailRecipients($recipients): array
    {
        if (empty($recipients)) {
            return [];
        }

        if (is_string($recipients)) {
            $trimmed = trim($recipients);
            if (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']')) {
                $decoded = json_decode($trimmed, true);
                $recipients = is_array($decoded) ? $decoded : [];
            } else {
                $recipients = preg_split('/[\r\n,;]+/', $trimmed);
            }
        }

        $emails = [];
        foreach ((array) $recipients as $item) {
            if (is_string($item)) {
                $clean = trim($item, " \t\n\r\0\x0B\"'[]");
                if (filter_var($clean, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = strtolower($clean);
                }
            }
        }

        return array_values(array_unique($emails));
    }

    /**
     * Kirim email tanpa lampiran lewat Power Automate.
     * Menggabungkan multi penerima dengan pemisah titik-koma (;).
     */
    protected function sendEmailViaPowerAutomate($recipients, string $subject, string $body, $cc = null): array
    {
        $emails = $this->normalizeEmailRecipients($recipients);

        if (empty($emails)) {
            return ['status' => 'error', 'message' => 'No recipients provided'];
        }

        $sendTo = implode(';', $emails);
        $ccEmails = !empty($cc) ? $this->normalizeEmailRecipients($cc) : [];
        $sendCC = !empty($ccEmails) ? implode(';', $ccEmails) : '';

        return sendPowerAutomateEmail([
            'SendTo'        => $sendTo,
            'Title'         => $subject,
            'MsgBody'       => $body,
            'AttchmentPath' => '',
            'AttchmentName' => '',
            'SendCC'        => $sendCC,
        ]);
    }

    /**
     * Send simple email without template
     *
     * @param string|array $recipients
     * @param string $subject
     * @param string $body
     * @param bool $isHtml
     * @param string|array|null $cc
     * @param string|array|null $bcc
     * @param array $attachments
     * @param int $configId
     * @return array
     */
    protected function sendSimpleEmail(
        $recipients,
        string $subject,
        string $body,
        bool $isHtml = true,
        $cc = null,
        $bcc = null,
        array $attachments = [],
        int $configId = 3
    ): array {
        try {
            $emails = $this->normalizeEmailRecipients($recipients);
            if (empty($emails)) {
                return [
                    'success' => false,
                    'message' => 'No valid recipients provided'
                ];
            }

            $ccEmails = !empty($cc) ? $this->normalizeEmailRecipients($cc) : [];
            $bccEmails = !empty($bcc) ? $this->normalizeEmailRecipients($bcc) : [];

            $isProduction  = app()->environment('production');
            $allowDevEmail = (bool) env('ENABLE_DEV_EMAIL', false);

            if (!$isProduction && !$allowDevEmail) {
                Log::info("AzureEmailService [DEV/LOCAL]: Pengiriman email dilewati pada lingkungan " . app()->environment() . " ke [" . implode(';', $emails) . "] subjek [{$subject}]. Tambahkan ENABLE_DEV_EMAIL=true di .env jika ingin mengirim email sungguhan.");
                return [
                    'success' => true,
                    'message' => 'Email sending skipped in non-production environment (set ENABLE_DEV_EMAIL=true in .env to send real emails).',
                ];
            }

            $azureService = $this->getAzureEmailService($configId);

            $emailData = [
                'to'          => implode(';', $emails),
                'subject'     => $subject,
                'body'        => $body,
                'cc'          => !empty($ccEmails) ? implode(';', $ccEmails) : '',
                'bcc'         => !empty($bccEmails) ? implode(';', $bccEmails) : '',
                'is_html'     => $isHtml,
                'attachments' => $attachments
            ];

            return $azureService->sendEmail($emailData);

        } catch (\Exception $e) {
            Log::error('Trait - Simple email sending failed: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Email sending failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check Azure email service connection
     *
     * @param int $configId
     * @return array
     */
    protected function checkEmailServiceConnection(int $configId = 3): array
    {
        try {
            $azureService = $this->getAzureEmailService($configId);
            return $azureService->testConnection();
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection test failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get email service token status
     *
     * @param int $configId
     * @return array
     */
    protected function getEmailServiceTokenStatus(int $configId = 3): array
    {
        try {
            $azureService = $this->getAzureEmailService($configId);
            return $azureService->checkTokenStatus();
        } catch (\Exception $e) {
            return [
                'has_token' => false,
                'is_valid' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
