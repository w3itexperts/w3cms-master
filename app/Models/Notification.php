<?php

namespace App\Models;

use App\Support\NotificationInstaller;
use App\Support\SmsService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Notification engine of W3CMS. Core and every module send with send().
 *
 * There is no code for a single event or module here: the texts are in the database and the
 * placeholders come from the notification files (see App\Support\NotificationInstaller).
 */
class Notification extends Model
{
	use HasFactory;

	public const EMAIL = 1;
	public const WEB   = 2; // website and mobile app: the row in this table
	public const SMS   = 3;

	private const CHANNELS = ['email' => self::EMAIL, 'web' => self::WEB, 'sms' => self::SMS];

	protected $table = 'notifications';
	protected $fillable = [
		'notification_config_id',
		'notification_types',
		'object_id',
		'sender_id',
		'receiver_id',
		'read',
	];

	/** Event rows and users already loaded in this request (bulk actions send many at once). */
	private static array $events = [];
	private static array $users = [];

	/** Emails and SMS waiting for the end of the request. */
	private static array $pending = [];

	/** Phone alerts waiting for the end of the request: ['SolarMitra' => [[...], ...]]. */
	private static array $pushes = [];

	public function notification_config()
	{
		return $this->belongsTo(NotificationConfig::class, 'notification_config_id', 'id');
	}

	public function sender()
	{
		return $this->belongsTo(User::class, 'sender_id', 'id');
	}

	public function receiver()
	{
		return $this->belongsTo(User::class, 'receiver_id', 'id');
	}

	/**
	 * Send the notification of an event.
	 *
	 *   $notification->send('LEAD-AL', $lead, ['to' => $userId]);
	 *
	 * @param string    $code   event code, e.g. LEAD-ANL
	 * @param mixed     $record the record (model) or its id; null when the event has none
	 * @param array     $options
	 *   to      user id, or array of user ids, that must get it (default: the Super Admin)
	 *   also    more user ids that get it in their list and on their phone, but no email or SMS
	 *   from    user id of the person who did the action (default: the logged-in user)
	 *   data    ['#TOKEN#' => value] values that are not in the record, e.g. #OTP# or #PASSWORD#
	 *   only    'email', 'web' or 'sms': send through this channel only
	 *   email / mobile   send to this address or number instead of the user's own
	 * @return bool false when nothing was sent. Never throws: a notification must not break the action.
	 */
	public function send(string $code, $record = null, array $options = []): bool
	{
		try {
			$owner = NotificationInstaller::owner($code);
			if (!NotificationInstaller::isActive($owner['source'])) {
				return false;
			}

			$event = $this->event($code, $owner['private']);
			if (!$event || (!$owner['private'] && (int) $event->status !== 1)) {
				return false;
			}

			$definition = NotificationInstaller::definition((string) $event->table_model, $owner['source']);
			$objectId   = $record instanceof Model ? $record->getKey() : $record;
			if (!$record instanceof Model) {
				$record = $record ? $this->records($definition, [$record])->first() : null;
			}

			$sender    = !empty($options['from']) ? $this->user($options['from']) : auth()->user();
			// An OTP goes only to the receiver that was named, never to the default Super Admin.
			$receivers = $owner['private'] && empty($options['to']) ? [] : $this->receivers($options);
			$templates = $event->notification_templates->keyBy('notification_type_id');
			$text      = $templates->map(fn ($template) => $template->subject.$template->content)->implode(' ');
			$values    = $this->values($text, $definition, $record, $sender, $options['data'] ?? []);
			$types     = $this->types($event->notification_types);
			$only      = self::CHANNELS[$options['only'] ?? ''] ?? null;

			if ($owner['private']) {
				return $this->sendPrivate($templates, $values, $receivers, $only, $options);
			}
			if ($only) {
				$types = array_values(array_intersect($types, [$only]));
			}

			foreach ($receivers as $receiverId => $user) {
				$row = $this->sendWeb($event->id, $types, $objectId, optional($sender)->id, $receiverId);
				$this->queuePush($owner['source'], $event, $row, $values);

				if (in_array(self::EMAIL, $types) && $templates->has(self::EMAIL)) {
					$template = $templates[self::EMAIL];
					$to       = $options['email'] ?? optional($user)->email;
					$subject  = $this->fillTemplate($template->subject, $values, true);
					$body     = $this->fillTemplate($template->content, $values);
					$this->afterResponse(fn () => $this->mailConfigured()
						&& $this->sendEmail($to, $subject, $body, optional($user)->full_name, $sender));
				}
				if (in_array(self::SMS, $types) && $templates->has(self::SMS)) {
					$template = $templates[self::SMS];
					$mobile   = $options['mobile'] ?? optional($user)->mobile;
					$text     = $this->fillTemplate($template->content, $values, true);
					$this->afterResponse(fn () => $this->sendSms($mobile, $text, $template->subject));
				}
			}

			$callback = NotificationInstaller::definitions()['also_notify'][$owner['source']] ?? null;
			$also     = array_merge((array) ($options['also'] ?? []), $callback ? (array) call_user_func($callback, $record, $sender) : []);
			$types    = array_values(array_intersect($types, [self::WEB]));
			foreach (array_unique(array_map('intval', $also)) as $userId) {
				if ($userId && !array_key_exists($userId, $receivers)) {
					$row = $this->sendWeb($event->id, $types, $objectId, optional($sender)->id, $userId);
					$this->queuePush($owner['source'], $event, $row, $values);
				}
			}

			return true;
		} catch (\Throwable $e) {
			Log::error('Notification failed', ['code' => $code, 'exception' => get_class($e), 'error' => $e->getMessage(), 'at' => basename($e->getFile()).':'.$e->getLine()]);

			return false;
		}
	}

	/**
	 * Older way to send, used by existing controllers. New code calls send().
	 */
	public function notification_entry($code = '', $table_id = '', $sender_id = '', $receiver_id = '')
	{
		return $this->send((string) $code, $table_id, ['from' => $sender_id, 'to' => $receiver_id]);
	}

	/**
	 * OTPs: sent at once so the caller knows the result, and never stored.
	 */
	private function sendPrivate($templates, array $values, array $receivers, ?int $only, array $options): bool
	{
		$user    = reset($receivers) ?: null;
		$channel = $only ?: self::EMAIL;
		if (!$templates->has($channel)) {
			return false;
		}
		$template = $templates[$channel];

		if ($channel === self::SMS) {
			return $this->sendSms($options['mobile'] ?? optional($user)->mobile, $this->fillTemplate($template->content, $values, true), $template->subject);
		}
		if ($channel === self::EMAIL) {
			return $this->sendEmail(
				$options['email'] ?? optional($user)->email,
				$this->fillTemplate($template->subject, $values, true),
				$this->fillTemplate($template->content, $values),
				optional($user)->full_name
			);
		}

		return false;
	}

	/**
	 * Send one email with the site's email layout.
	 */
	public function sendEmail(?string $to, string $subject, string $body, ?string $toName = null, $replyTo = null): bool
	{
		if (!$to) {
			return false;
		}
		try {
			if (config('mail.mailers.smtp.timeout') === null) {
				config(['mail.mailers.smtp.timeout' => 10]);
			}
			Mail::html($this->emailLayout($body), function ($mail) use ($to, $toName, $subject, $replyTo) {
				$mail->to($to, $toName)->subject($subject);
				// The site sends the mail; the person who did the action only gets the answers.
				if ($replyTo && !empty($replyTo->email)) {
					$mail->replyTo($replyTo->email, $replyTo->full_name);
				}
			});

			return true;
		} catch (\Throwable $e) {
			Log::error('Notification email not sent', ['exception' => get_class($e), 'error' => Str::limit($e->getMessage(), 300)]);

			return false;
		}
	}

	/**
	 * Send one SMS. $contentId is the DLT content id (kept in the subject of the SMS template).
	 */
	public function sendSms(?string $mobile, string $text, ?string $contentId = null): bool
	{
		return $mobile ? app(SmsService::class)->send($mobile, $text, $contentId) : false;
	}

	/**
	 * Save the notification for one user. It is the history on the All Notifications pages, and
	 * when the web channel is on it is also what the bell and the mobile app show.
	 */
	public function sendWeb($configId, array $types, $objectId, $senderId, $receiverId): self
	{
		$row = self::create([
			'notification_config_id' => $configId,
			'notification_types'     => implode(',', $types),
			'object_id'              => (int) $objectId,
			'sender_id'              => $senderId ?: null,
			'receiver_id'            => $receiverId ?: null,
		]);
		self::forgetUnread($receiverId);

		return $row;
	}

	/**
	 * A module can bring its own phone alerts ('push' in its notifications.php). Core only hands
	 * it the new rows at the end of the request; nobody gets an alert for what they did themselves.
	 */
	private function queuePush(string $source, $event, self $row, array $values): void
	{
		if (empty(NotificationInstaller::definitions()['push'][$source])
			|| !in_array(self::WEB, $this->types($row->notification_types))
			|| !$row->receiver_id || (int) $row->receiver_id === (int) $row->sender_id) {
			return;
		}
		if (!self::$pushes) {
			$this->afterResponse(fn () => self::sendPushes());
		}
		self::$pushes[$source][] = [
			'id'        => $row->id,
			'user_id'   => (int) $row->receiver_id,
			'title'     => (string) $event->title,
			// Now, not later: a deleted record is gone at the end of the request
			'text'      => $this->shortText($event, $values),
			'model'     => (string) $event->table_model,
			'object_id' => (int) $row->object_id,
		];
	}

	private static function sendPushes(): void
	{
		$pushes       = self::$pushes;
		self::$pushes = [];
		foreach ($pushes as $source => $items) {
			try {
				// A row can be gone when the action was rolled back
				$saved = self::whereIn('id', array_column($items, 'id'))->pluck('id')->flip();
				$items = array_values(array_filter($items, fn ($item) => $saved->has($item['id'])));
				if ($items) {
					call_user_func(NotificationInstaller::definitions()['push'][$source], $items);
				}
			} catch (\Throwable $e) {
				Log::error('Phone alerts not sent', ['module' => $source, 'exception' => get_class($e), 'error' => Str::limit($e->getMessage(), 300)]);
			}
		}
	}

	/* ---------- Reading: lists and bell ---------- */

	/**
	 * Notifications of one user that belong in the bell and the mobile app (web channel on).
	 */
	public function scopeForBell($query, $userId)
	{
		return $query->where('receiver_id', $userId)
			->whereRaw('FIND_IN_SET(?, notification_types)', [self::WEB])
			->whereNotIn('notification_config_id', self::hiddenConfigIds());
	}

	/**
	 * Leave out events of disabled modules.
	 */
	public function scopeVisible($query)
	{
		return $query->whereNotIn('notification_config_id', self::hiddenConfigIds());
	}

	/**
	 * What one user still has to read. The bell, the sidebar and the page all count with this.
	 */
	public function scopeUnreadFor($query, $userId)
	{
		return $query->forBell($userId)->where('read', '0');
	}

	private static function hiddenConfigIds(): array
	{
		$codes = NotificationInstaller::disabledCodes();

		return $codes ? NotificationConfig::whereIn('code', $codes)->pluck('id')->all() : [];
	}

	public static function unreadCount($userId): int
	{
		return (int) Cache::remember('notifications.unread.'.$userId, 60, fn () => self::unreadFor($userId)->count());
	}

	/**
	 * Mark as read, or one notification as unread. Only rows addressed to this user are changed.
	 *
	 * @param int|null $id one notification, or null for all (all can only be marked as read)
	 */
	public static function markRead($userId, $id = null, bool $read = true): int
	{
		$read  = $read || !$id;
		$count = self::where('receiver_id', $userId)
			->where('read', $read ? '0' : '1')
			->when($id, fn ($query) => $query->where('id', $id))
			->update(['read' => $read ? '1' : '0']);
		self::forgetUnread($userId);

		return $count;
	}

	/**
	 * Delete one notification, only when it is addressed to this user.
	 */
	public static function deleteOwn($userId, $id): bool
	{
		$deleted = self::where('receiver_id', $userId)->where('id', $id)->delete();
		self::forgetUnread($userId);

		return $deleted > 0;
	}

	public static function forgetUnread($userId): void
	{
		Cache::forget('notifications.unread.'.$userId);
	}

	/**
	 * Newest unread notifications of one user for the bell.
	 */
	public function bellItems($userId): array
	{
		$rows     = self::unreadFor($userId)->orderByDesc('id')->limit((int) config('Reading.nodes_per_page') ?: 10)->get();
		$messages = $this->messages($rows);

		return $rows->map(fn ($row) => [
			'id'    => $row->id,
			'title' => $messages[$row->id]['title'],
			'color' => $messages[$row->id]['color'],
			'text'  => $messages[$row->id]['text'],
			'time'  => optional($row->created_at)->diffForHumans(),
		])->all();
	}

	/**
	 * Bootstrap colour of an event, from its title: deleted, changed, added, anything else.
	 */
	private static function color(string $title): string
	{
		$words = [
			'danger'  => 'delete|trash|remove|reject|cancel|fail',
			'warning' => 'update|change|edit|status|reset',
			'success' => 'add|new|create|accept|approve|register',
		];
		foreach ($words as $color => $pattern) {
			if (preg_match('/\b('.$pattern.')/i', $title)) {
				return $color;
			}
		}

		return 'primary';
	}

	/**
	 * Data of an All Notifications page: one page of rows, their messages and the categories.
	 *
	 * @param \Illuminate\Database\Eloquent\Builder $query everything this user may see
	 * Filters read from the request: category, read_status, module, date_from, date_to.
	 * $perPage: rows per page, default is the site's setting.
	 */
	public function inbox($query, $request, $userId, ?int $perPage = null): array
	{
		$query->visible();

		// The categories always show everything the user may see, the filters only change the list.
		$configs    = NotificationConfig::whereIn('id', (clone $query)->select('notification_config_id')->distinct())->get(['id', 'code', 'table_model']);
		$unread     = self::unreadFor($userId)->groupBy('notification_config_id')->selectRaw('notification_config_id, COUNT(*) as total')->pluck('total', 'notification_config_id');
		$categories = $modules = [];
		foreach ($configs as $config) {
			$owner  = NotificationInstaller::owner((string) $config->code)['source'];
			$source = NotificationInstaller::modelSource((string) $config->table_model, $owner);
			$key    = $source.'-'.$config->table_model;

			$modules[$owner][] = $config->id;
			$categories[$key] ??= [
				'label'  => NotificationInstaller::label((string) $config->table_model),
				'source' => $source,
				'icon'   => NotificationInstaller::definition((string) $config->table_model, $owner)['icon'] ?? 'icon-bell',
				'unread' => 0,
				'ids'    => [],
			];
			$categories[$key]['ids'][]   = $config->id;
			$categories[$key]['unread'] += (int) ($unread[$config->id] ?? 0);
		}
		// Core and a module can use the same name, then the module's name is added.
		$names = array_count_values(array_column($categories, 'label'));
		foreach ($categories as &$category) {
			if ($names[$category['label']] > 1 && $category['source'] !== NotificationInstaller::CORE) {
				$category['label'] .= ' ('.NotificationInstaller::label($category['source']).')';
			}
		}
		unset($category);
		uasort($categories, fn ($a, $b) => strcasecmp($a['label'], $b['label']));

		$status = $request->input('read_status');
		$module = (string) $request->input('module');
		$query->with('sender', 'receiver')
			->when($categories[(string) $request->input('category')] ?? null, fn ($q, $category) => $q->whereIn('notification_config_id', $category['ids']))
			->when($module !== '', fn ($q) => $q->whereIn('notification_config_id', $modules[$module] ?? []))
			->when($status === '0', fn ($q) => $q->unreadFor($userId))
			->when($status === '1', fn ($q) => $q->where('read', '1'))
			->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('date_from')))
			->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('date_to')))
			->orderByDesc('id');

		$perPage       = $perPage ?: ((int) config('Reading.nodes_per_page') ?: 10);
		$notifications = (clone $query)->paginate($perPage);
		if ($notifications->isEmpty() && $notifications->currentPage() > 1) {
			// The last row of the last page was deleted or read
			$notifications = $query->paginate($perPage, ['*'], 'page', $notifications->lastPage());
		}

		return [
			'notifications' => $notifications->withQueryString(),
			'messages'      => $this->messages($notifications),
			'categories'    => $categories,
			'unread'        => (int) $unread->sum(),
			'userId'        => (int) $userId,
		];
	}

	/**
	 * Messages for a page of notifications. Events, records and senders are loaded once for
	 * the whole page instead of once per row.
	 *
	 * @return array [notification id => ['title' => event title, 'html' => full message, 'text' => one short line, 'category' => key]]
	 */
	public function messages($notifications): array
	{
		$rows    = collect($notifications instanceof \Illuminate\Contracts\Pagination\Paginator ? $notifications->items() : $notifications);
		$events  = NotificationConfig::with('notification_templates')->whereIn('id', $rows->pluck('notification_config_id')->unique())->get()->keyBy('id');
		$senders = User::whereIn('id', $rows->pluck('sender_id')->filter()->unique())->get()->keyBy('id');

		$definitions = $records = [];
		foreach ($events as $event) {
			$source = NotificationInstaller::owner((string) $event->code)['source'];
			$event->definition_key = NotificationInstaller::modelSource((string) $event->table_model, $source).'-'.$event->table_model;
			$definitions[$event->definition_key] ??= NotificationInstaller::definition((string) $event->table_model, $source);
		}
		foreach ($rows->groupBy(fn ($row) => optional($events->get($row->notification_config_id))->definition_key) as $key => $group) {
			$records[$key] = $this->records($definitions[$key] ?? [], $group->pluck('object_id')->unique()->all())->keyBy(fn ($record) => $record->getKey());
		}

		$messages = [];
		foreach ($rows as $row) {
			$event = $events->get($row->notification_config_id);
			if (!$event) {
				$messages[$row->id] = ['title' => '', 'html' => '', 'text' => '', 'category' => '', 'color' => 'primary'];
				continue;
			}
			$record = $records[$event->definition_key]->get($row->object_id);
			[$content, $short] = $this->webTemplates($event);

			$values = $this->values($content.$short, $definitions[$event->definition_key], $record, $senders->get($row->sender_id));

			$messages[$row->id] = [
				'title'    => (string) $event->title,
				'html'     => $this->fillTemplate((string) $content, $values),
				'text'     => $this->shortText($event, $values),
				'category' => $event->definition_key,
				'color'    => self::color((string) $event->title),
			];
		}

		return $messages;
	}

	/**
	 * Templates shown on the website and in the app: [full message, short line]. Without a web
	 * template it is the email, with its subject as the short line.
	 */
	private function webTemplates($event): array
	{
		$byType = $event->notification_templates->keyBy('notification_type_id');
		$web    = (string) optional($byType->get(self::WEB))->content;
		$email  = $byType->get(self::EMAIL);

		return trim(strip_tags($web)) !== ''
			? [$web, $web]
			: [(string) optional($email)->content, (string) optional($email)->subject];
	}

	private function shortText($event, array $values): string
	{
		return Str::limit($this->fillTemplate($this->webTemplates($event)[1], $values, true) ?: (string) $event->title, 140);
	}

	/**
	 * Message of a single notification. Lists use messages(), which is much faster.
	 */
	public function get_message($table_model, $notification_config_id, $sender_id, $receiver_id, $object_id)
	{
		$row = new self(['notification_config_id' => $notification_config_id, 'sender_id' => $sender_id, 'object_id' => $object_id]);
		$row->id = 0;

		return $this->messages([$row])[0]['html'];
	}

	/* ---------- Placeholders ---------- */

	/**
	 * All placeholders with their help text, for the add / edit event screens.
	 */
	public function defaultPlaceholder()
	{
		$html = '<b>Every event</b> <br>#USERNAME#: Username can display with this placeholder.<br>';
		foreach ($this->siteTokens() as $token => $guideline) {
			$html .= $token.': '.$guideline.'<br>';
		}
		foreach (NotificationInstaller::definitions()['models'] as $source => $models) {
			foreach ($models as $model => $definition) {
				if (empty($definition['placeholders'])) {
					continue;
				}
				$html .= '<b>'.e(($source === NotificationInstaller::CORE ? '' : $source.' ').$model).' Configuration </b> <br>';
				foreach ($definition['placeholders'] as $token => $placeholder) {
					$html .= $token.': '.e($placeholder['guideline'] ?? '').'<br>';
				}
			}
		}

		return $html;
	}

	/**
	 * Values of the placeholders of one record: ['#TOKEN#' => ['value' => ..., 'html' => bool]].
	 * Only placeholders that are used in $text are worked out, some of them need queries.
	 */
	private function values(string $text, array $definition, $record, $sender, array $data = []): array
	{
		$values = $this->siteValues();
		$values['#USERNAME#'] = ['value' => optional($sender)->full_name, 'html' => false];

		foreach ($definition['placeholders'] ?? [] as $token => $placeholder) {
			if (!str_contains($text, $token)) {
				continue;
			}
			$value = null;
			if ($record && isset($placeholder['value'])) {
				$value = call_user_func($placeholder['value'], $record);
			} elseif ($record && isset($placeholder['field'])) {
				$value = data_get($record, $placeholder['field']);
			}
			$values[$token] = ['value' => $value, 'html' => !empty($placeholder['html'])];
		}
		foreach ($data as $token => $value) {
			$values[$token] = ['value' => $value, 'html' => false];
		}

		return $values;
	}

	/**
	 * Put the values into a template. Values are escaped, so a name typed by a visitor cannot
	 * add HTML to an email or an admin page. $plain = subject and SMS, which are not HTML.
	 */
	private function fillTemplate(?string $template, array $values, bool $plain = false): string
	{
		$replace = [];
		foreach ($values as $token => $item) {
			$value = empty($item['value']) || is_array($item['value']) ? '' : (string) $item['value'];
			if ($plain) {
				$value = $item['html'] ? strip_tags($value) : $value;
			} elseif (!$item['html']) {
				$value = e($value);
			}
			$replace[$token] = $value;
		}
		if (!$plain) {
			return strtr((string) $template, $replace);
		}

		$template = html_entity_decode(strip_tags((string) $template), ENT_QUOTES | ENT_HTML5, 'UTF-8');

		return trim(preg_replace('/[\r\n]+/', ' ', strtr($template, $replace)));
	}

	private function siteTokens(): array
	{
		return [
			'#SITETITLE#'    => 'Site title can display with this placeholder.',
			'#SITELINK#'     => 'Site link can display with this placeholder.',
			'#ADMINEMAIL#'   => 'Admin email can display with this placeholder.',
			'#SUPPORTEMAIL#' => 'Support email can display with this placeholder.',
			'#SITEADDRESS#'  => 'Site address can display with this placeholder.',
			'#SITELOGO#'     => 'Site logo can display with this placeholder.',
			'#LOGINLINK#'    => 'Login link can display with this placeholder.',
			'#REGESTERLINK#' => 'Registration link can display with this placeholder.',
		];
	}

	private function siteValues(): array
	{
		return [
			'#SITETITLE#'    => ['value' => config('Site.title'), 'html' => false],
			'#SITELINK#'     => ['value' => config('Site.link'), 'html' => false],
			'#ADMINEMAIL#'   => ['value' => config('Site.admin_email'), 'html' => false],
			'#SUPPORTEMAIL#' => ['value' => config('Site.support_email'), 'html' => false],
			'#SITEADDRESS#'  => ['value' => config('Site.company_address'), 'html' => false],
			'#SITELOGO#'     => ['value' => '<img  src="'.asset('storage/configuration-images/'.config('Site.logo')).'" />', 'html' => true],
			'#LOGINLINK#'    => ['value' => '<a href="'.route('login').'">Account login link</a>', 'html' => true],
			'#REGESTERLINK#' => ['value' => '<a href="javascript:void(0);">Account Registration link</a>', 'html' => true],
		];
	}

	/** Value of #ROLE# */
	public static function userRoles($user): string
	{
		return $user->getRoleNames()->implode(',');
	}

	/** Value of #PROFILE# */
	public static function userPicture($user): string
	{
		$image = !empty($user->profile) ? asset('storage/user-images/'.$user->profile) : config('constants.user_default_img');

		return '<img src="'.e($image).'" width="100px" height="100px" alt="'.e($user->full_name).'">';
	}

	/* ---------- Loading ---------- */

	/**
	 * The event with its templates. Private events fall back to the module's file, so a
	 * missing row can never stop somebody from logging in with an OTP.
	 */
	private function event(string $code, bool $private)
	{
		$key = strtoupper($code);
		if (!array_key_exists($key, self::$events)) {
			$event = NotificationConfig::with('notification_templates')->where('code', $code)->first();
			$file  = $private ? NotificationInstaller::event($code) : null;
			if ($file) {
				$event ??= new NotificationConfig(['code' => $code, 'title' => $file['title'], 'table_model' => $file['model']]);
				$templates = $event->notification_templates->keyBy('notification_type_id');
				foreach ($file['templates'] as $type => $template) {
					if (trim(strip_tags((string) optional($templates->get($type))->content)) === '') {
						$row = new NotificationTemplate(['subject' => $template['subject'] ?? '', 'content' => $template['content']]);
						$row->notification_type_id = $type;
						$templates->put($type, $row);
					}
				}
				$event->setRelation('notification_templates', $templates->values());
			}
			self::$events[$key] = $event;
		}

		return self::$events[$key];
	}

	/**
	 * Records of one definition, also when they are in the trash.
	 */
	private function records(array $definition, array $ids)
	{
		$class = $definition['class'] ?? null;
		if (!$class || !$ids || !class_exists($class)) {
			return collect();
		}

		$query = $class::query();
		if (in_array(SoftDeletes::class, class_uses_recursive($class))) {
			$query->withTrashed();
		}

		return $query->with($definition['with'] ?? [])
			->where($definition['where'] ?? [])
			->whereIn((new $class)->getQualifiedKeyName(), $ids)
			->get();
	}

	/**
	 * @return array [user id => User|null]
	 */
	private function receivers(array $options): array
	{
		$ids = array_filter((array) ($options['to'] ?? null));
		if (!$ids) {
			$ids = [config('constants.superadmin')];
		}
		$receivers = [];
		foreach ($ids as $id) {
			$id = $id instanceof User ? $id->id : (int) $id;
			$receivers[$id] = $this->user($id);
		}

		return $receivers;
	}

	private function user($id)
	{
		if (!array_key_exists((int) $id, self::$users)) {
			self::$users[(int) $id] = User::find($id);
		}

		return self::$users[(int) $id];
	}

	private function types($types): array
	{
		return array_map('intval', array_filter(explode(',', (string) $types)));
	}

	public static function flushLookups(): void
	{
		self::$events = [];
		self::$users = [];
	}

	/* ---------- Email helpers ---------- */

	/**
	 * Run after the page was sent to the browser, so nobody waits for the mail server.
	 */
	private function afterResponse(callable $callback): void
	{
		if (!self::$pending) {
			app()->terminating(function () {
				$callbacks = self::$pending;
				self::$pending = [];
				foreach ($callbacks as $callback) {
					$callback();
				}
			});
		}
		self::$pending[] = $callback;
	}

	/**
	 * Without SMTP details the site has no mail: skip quietly instead of failing on every save.
	 */
	private function mailConfigured(): bool
	{
		if (config('mail.default') !== 'smtp') {
			return true;
		}

		return config('mail.mailers.smtp.host') && config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password');
	}

	/**
	 * The layout is a view of the admin theme. Website and mobile API requests use another
	 * theme, so there it is loaded by its path.
	 */
	private function emailLayout(string $body): string
	{
		if (view()->exists('emails.notification_email')) {
			return view('emails.notification_email', ['description' => $body])->render();
		}
		$file = base_path('themes/'.config('Theme.select_admin_theme', 'admin/zenix').'/resources/views/emails/notification_email.blade.php');

		return is_file($file) ? view()->file($file, ['description' => $body])->render() : $body;
	}
}
