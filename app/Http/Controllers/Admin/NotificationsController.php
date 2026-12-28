<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notification;
use App\Models\NotificationConfig;
use App\Models\NotificationTemplate;
use App\Support\NotificationInstaller;

class NotificationsController extends Controller
{
    /**
     * All Notifications, newest first. The Super Admin sees everybody's, other users what was
     * sent to them or done by them. Categories, tabs and filters load only the list (AJAX).
     */
    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date',
        ]);

        $user  = auth()->user();
        $query = Notification::query()
            ->when(!$user->hasRole(config('constants.roles.admin')), fn ($query) => $query->where(
                fn ($own) => $own->where('receiver_id', $user->id)->orWhere('sender_id', $user->id)
            ));
        $data = (new Notification())->inbox($query, $request, $user->id);

        if ($request->ajax()) {
            // Not cached: the same address must open as a full page with the Back button
            return response()->view('admin.elements.notification_list', $data)->header('Cache-Control', 'no-store');
        }

        return view('admin.notifications.index', $data + [
            'groups'     => NotificationInstaller::groups(),
            'page_title' => __('common.notifications'),
        ]);
    }

    /**
     * Newest unread notifications of the logged-in user for the bell in the header.
     */
    public function bell()
    {
        return response()->json([
            'status' => true,
            'unread' => Notification::unreadCount(auth()->id()),
            'items'  => (new Notification())->bellItems(auth()->id()),
        ]);
    }

    /**
     * Mark one notification, or all of them, as read; one also as unread (read=0).
     * Only the logged-in user's own rows change.
     */
    public function mark_read(Request $request, $id = null)
    {
        Notification::markRead(auth()->id(), $id, $request->input('read') !== '0');

        return response()->json(['status' => true, 'unread' => Notification::unreadCount(auth()->id())]);
    }

    /**
     * Delete one notification of the logged-in user.
     */
    public function remove($id)
    {
        $deleted = Notification::deleteOwn(auth()->id(), $id);

        return response()->json(['status' => $deleted, 'unread' => Notification::unreadCount(auth()->id())], $deleted ? 200 : 404);
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $page_title = __('common.notifications');
        $placeholderData = (new Notification())->defaultPlaceholder();
        return view('admin.notifications.create', compact('placeholderData', 'page_title'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->validateEvent($request);

        return $this->saveEvent($request, new NotificationConfig(), 'common.notification_added_successfully');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $page_title = __('common.notifications');
        $templatesObj = new NotificationTemplate();
        $notification_template  = NotificationConfig::findorFail($id);
        $placeholderData = (new Notification())->defaultPlaceholder();
        $code_locked = NotificationInstaller::event($notification_template->code) !== null;
        return view('admin.notifications.edit', compact('notification_template', 'templatesObj', 'placeholderData', 'code_locked', 'page_title'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $notificationConfig = NotificationConfig::findorFail($id);
        $this->validateEvent($request, $id);

        return $this->saveEvent($request, $notificationConfig, 'common.notification_updated_successfully');
    }

    /**
     * Remove an event with its templates and notification history.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $notifications_config = NotificationConfig::findorFail($id);

        if (NotificationInstaller::owner($notifications_config->code)['private']) {
            return redirect()->route('admin.notification.notifications_config')->with('error', __('common.notification_otp_locked'));
        }
        if (NotificationInstaller::deleteEvents([$notifications_config->code])) {
            return redirect()->route('admin.notification.notifications_config')->with('success', __('common.notification_deleted_successfully'));
        }
        return redirect()->route('admin.notification.notifications_config')->with('error', __('common.something_went_wrong'));
    }

    /**
     * Events of the system and of each module, in one accordion per group.
     */
    public function notifications_config(Request $request)
    {
        $page_title = __('common.notifications');
        $filtered = $request->filled('title') || $request->filled('code');

        $query = NotificationConfig::query();
        if($request->filled('title')) {
            $query->where('title', 'like', "%{$request->input('title')}%");
        }
        if($request->filled('code')) {
            $query->where('code', 'like', "%{$request->input('code')}%");
        }

        $groups = $this->eventGroups($query);
        return view('admin.notifications.notifications_config', compact('groups', 'filtered', 'page_title'));
    }

    public function edit_template(Request $request, $config_id='')
    {
        return $this->templateForm($request, $config_id, 'admin.notifications.edit_template', 'common.notification_template_updated_successfully');
    }

    public function edit_email_template(Request $request, $config_id='')
    {
        return $this->templateForm($request, $config_id, 'admin.notifications.edit_email_template', 'common.email_notification_updated_successfully');
    }

    public function edit_web_template(Request $request, $config_id='')
    {
        return $this->templateForm($request, $config_id, 'admin.notifications.edit_web_template', 'common.web_notification_updated_successfully');
    }

    public function edit_sms_template(Request $request, $config_id='')
    {
        return $this->templateForm($request, $config_id, 'admin.notifications.edit_sms_template', 'common.sms_notification_updated_successfully');
    }

    /**
     * Switch events and channels on or off. Each group has its own form, so saving one group
     * never touches another one, and a large group cannot hit PHP's max_input_vars together
     * with the rest.
     */
    public function settings(Request $request)
    {
        $page_title = __('common.notifications');
        $groups = $this->eventGroups(NotificationConfig::query());

        if($request->isMethod('post'))
        {
            $source = (string) $request->input('group');
            // "complete" is the last field of the form: without it PHP cut the request off.
            if(!isset($groups[$source]) || !$request->has('complete'))
            {
                return redirect()->back()->with('error', __('common.something_went_wrong'));
            }

            $posted = (array) $request->input('notification_types', []);
            foreach($groups[$source]['events'] as $event)
            {
                if($event->is_private)
                {
                    continue;
                }

                $row = (array) ($posted[$event->id] ?? []);
                $event->status = isset($row['all']) ? 1 : 0;
                if($event->status)
                {
                    // The channels of a switched-off event are not posted, they keep their value.
                    $event->notification_types = implode(',', array_intersect([1, 2, 3], array_keys($row)));
                }
                if($event->isDirty(['status', 'notification_types']))
                {
                    NotificationConfig::where('id', $event->id)->update(['status' => $event->status, 'notification_types' => $event->notification_types]);
                }
            }
            return redirect()->route('admin.notification.settings', ['open' => $source])->with('success', __('common.notification_settings_updated_successfully'));
        }

        return view('admin.notifications.settings', compact('groups', 'page_title'));
    }

    /**
     * Events grouped by owner: ['Core' => ['title', 'events'], 'SolarMitra' => [...]].
     * Groups without events and disabled modules are left out.
     */
    private function eventGroups($query): array
    {
        $events = $query->select('id', 'title', 'code', 'notification_types', 'status')->orderBy('id')->get()
            ->each(function ($event) {
                $owner = NotificationInstaller::owner($event->code);
                $event->source = $owner['source'];
                $event->is_private = $owner['private'];
                $event->syncOriginal();
            })
            ->groupBy('source');

        $groups = [];
        foreach (NotificationInstaller::groups() as $source => $group) {
            if ($events->has($source)) {
                $groups[$source] = ['title' => $group['title'], 'events' => $events[$source]];
            }
        }

        return $groups;
    }

    private function configIds(array $codes)
    {
        return NotificationConfig::whereIn('code', $codes)->pluck('id');
    }

    private function validateEvent(Request $request, $id = null): void
    {
        $this->validate($request,
            [
                'title'                     => 'required',
                'code'                      => 'required|unique:notification_config,code'.($id ? ','.$id : ''),
                'table_model'               => 'required',
            ],
            [
                'title.required'                => 'The title field is required.',
                'code.required'                 => 'The code field is required.',
                'table_model.required'          => 'The table model field is required.',
            ],
        );
    }

    private function saveEvent(Request $request, NotificationConfig $notificationConfig, string $message)
    {
        // The code of an installed event is the link to its module, it must not change.
        if (!$notificationConfig->exists || NotificationInstaller::event($notificationConfig->code) === null) {
            $notificationConfig->code               = $request->code;
        }
        $notificationConfig->title                  = $request->title;
        $notificationConfig->table_model            = $request->table_model;
        $notificationConfig->notification_types     = $request->notification_types ? implode(',', array_keys($request->notification_types)) : '';
        $notificationConfig->placeholders           = (string) $request->placeholders;

        if ($notificationConfig->save()) {
            $this->saveTemplates($request, $notificationConfig->id);
            return redirect()->route('admin.notification.notifications_config')->with('success', __($message));
        }
        return redirect()->route('admin.notification.notifications_config')->with('error', __('common.something_went_wrong'));
    }

    private function templateForm(Request $request, $config_id, string $view, string $message)
    {
        $notification_config = NotificationConfig::select('id', 'title', 'placeholders')->findorFail($config_id);

        if($request->isMethod('post'))
        {
            $this->saveTemplates($request, $notification_config->id);
            return redirect()->route('admin.notification.notifications_config')->with('success', __($message));
        }

        $page_title = __('common.notifications');
        $templatesObj = new NotificationTemplate();
        return view($view, compact('notification_config', 'config_id', 'templatesObj', 'page_title'));
    }

    /**
     * Save the posted texts: content[1] email, content[2] web, content[3] SMS.
     * The subject of an SMS template holds its DLT content id.
     */
    private function saveTemplates(Request $request, $config_id): void
    {
        foreach (array_intersect_key((array) $request->content, [1 => 1, 2 => 1, 3 => 1]) as $type => $content)
        {
            $template = (new NotificationTemplate())->get_notification_template($config_id, $type) ?: new NotificationTemplate();
            if($type == 1)
            {
                $template->subject = (string) $request->subject;
            }
            elseif($type == 3 && $request->has('sms_content_id'))
            {
                $template->subject = trim((string) $request->sms_content_id);
            }
            $template->subject                  = (string) $template->subject;
            $template->slug                     = \Str::limit(\Str::slug($template->subject), 250, '');
            $template->notification_config_id   = $config_id;
            $template->notification_type_id     = $type;
            $template->content                  = $content;
            $template->save();
        }
    }
}