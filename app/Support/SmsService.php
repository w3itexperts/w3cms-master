<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends one SMS through the HTTP gateway configured with the SMS_PARAM_* keys in .env
 * (read in config/services.php). Never logs the number, the text or the gateway URL,
 * because they contain OTPs and gateway credentials.
 */
class SmsService
{
	/**
	 * @param string|null $contentId DLT content id of this text; empty = the SMS_PARAM_dltContentId default
	 */
	public function send(string $mobile, string $message, ?string $contentId = null): bool
	{
		$params = (array) config('services.sms', []);
		$apiUrl = (string) ($params['api_url'] ?? '');
		unset($params['api_url']);

		if ($apiUrl === '') {
			Log::error('SMS not sent: SMS_PARAM_API_URL is not configured');

			return false;
		}
		if (trim($mobile) === '' || trim($message) === '') {
			return false;
		}

		$params['to'] = $mobile;
		$params['text'] = $message;
		if ($contentId !== null && $contentId !== '') {
			$params['dltContentId'] = $contentId;
		}

		try {
			$response = Http::connectTimeout(5)->timeout(10)->get($apiUrl, $params);
		} catch (\Throwable $e) {
			Log::error('SMS not sent: gateway could not be reached', ['exception' => get_class($e)]);

			return false;
		}

		$statusCode = $response->json('statusCode');
		if (!$response->successful() || ($statusCode !== null && (int) $statusCode !== 200)) {
			Log::error('SMS not sent: gateway refused it', ['http' => $response->status(), 'statusCode' => $statusCode]);

			return false;
		}

		return true;
	}
}
