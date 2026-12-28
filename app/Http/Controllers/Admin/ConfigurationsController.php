<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helper\dzHelper;
use Illuminate\Http\Request;
use App\Models\Configuration;
use App\Models\Language;
use App\Models\Notification;
use App\Models\Page;
use App\Models\Role;
use Storage;
use Str;
use Carbon\Carbon;

class ConfigurationsController extends Controller
{
    public function admin_index(Request $request) {
        $page_title = __('common.configuration');

        $resultQuery = Configuration::select('id', 'name', 'value');

        if($request->isMethod('get') && $request->input('todo') == 'Filter')
        {
            if($request->filled('title')) {
                $resultQuery->where('title', 'like', "%{$request->input('title')}%");
            }
            if($request->filled('name')) {
                $resultQuery->where('name', 'like', "%{$request->input('name')}%");
            }
        }
        $configurations = $resultQuery->orderBy('order')->paginate(config('Reading.nodes_per_page'));
        return view('admin.configurations.admin_index', compact('configurations', 'page_title'));

    }

    public function admin_prefix(Request $request, $prefix = NULL) {
        $page_title = __('common.configuration');

        if($request->isMethod('post')) {

            if($request->has('Configuration')) {
                $newArr = array();
                $fileNameArr = $this->__imageSave($request);

                foreach ($request->input('Configuration') as $key => $config_value) {


                    if(!isset($config_value['value']) && $config_value['input_type'] == 'checkbox') {
                        $config_value['value'] = 0;
                    }
                    else if($config_value['input_type'] == 'multiple_checkbox') {
                        if (isset($config_value['value']) ){

                            $config_value['value'] = array_keys($config_value['value']);
                            $config_value['value'] = implode(',',  $config_value['value']);
                        }
                        else {
                            $config_value['value'] = '';
                        }
                    }
                    else if(isset($config_value['value'])) {
                        $config_value['value'] = $config_value['value'];


                    }
                    if(array_key_exists($key, $fileNameArr))
                    {
                        $config_value['value'] = $fileNameArr[$key];
                    }
                    $res = Configuration::where('id', '=', $key)->update($config_value);
                }
                return redirect()->back()->with('success', __('common.config_update_success'));
            } else
            {
                return redirect()->back()->with('error', __('common.problem_in_form_submition'));
            }
        } else {
            $page_title = $prefix;
            if($prefix == 'Permalink')
            {
                $routesType = array(
                                'Plain'             => '',
                                'DayName'           => '/%year%/%month%/%day%/%slug%/',
                                'MonthName'         => '/%year%/%month%/%slug%/',
                                'Numeric'           => '/archives/%post_id%',
                                'PostName'          => '/%slug%/',
                                'CustomeStructure'  => 'custom',
                            );
                $configuration = Configuration::select('id', 'name', 'value', 'title', 'description', 'input_type', 'editable', 'weight', 'params')->where('name', 'LIKE', $prefix.'%')->first();
                return view('admin.configurations.admin_permalink_prefix', compact('configuration', 'prefix', 'routesType','page_title'));
            }
            else if($prefix == 'Site')
            {
                return $this->admin_site($request, $prefix);
            }
            else if($prefix == 'Discussion')
            {
                return $this->admin_discussion($request, $prefix);
            }
            else if($prefix == 'Environment')
            {
                return $this->admin_environment($request, $prefix);
            }
            $configurations = Configuration::select('id', 'name', 'value', 'title', 'description', 'input_type', 'editable', 'weight', 'params', 'order')->where('name', 'LIKE', $prefix.'%')->orderBy('order', 'asc')->get();

            return view('admin.configurations.admin_prefix', compact('configurations', 'prefix','page_title'));
        }
    }

    public function admin_view($id = null) {
        $configuration = Configuration::select('id', 'name', 'value')->firstWhere('id', $id);
        return view('admin.configurations.admin_view', compact('configuration'));
    }

    public function admin_add(Request $request){
        if($request->isMethod('post')) {

            $validation = $this->validate($request, [
                    'Configuration.name' => 'required|unique:configurations,name',
                ]
            );

            $new_configuration = [
                'name'              => $request->input('Configuration.name'),
                'value'             => $request->input('Configuration.value'),
                'title'             => $request->input('Configuration.title'),
                'input_type'        => $request->input('Configuration.input_type'),
                'description'       => $request->input('Configuration.description') ? $request->input('Configuration.description') : '',
                'params'            => $request->input('Configuration.params') ? $request->input('Configuration.params') : '',
                'editable'          => $request->input('Configuration.editable') ? 1 : 0,
            ];

            $res = Configuration::create($new_configuration);

            if($res)
            {
                (new Notification())->send('ADMIN-NC', $res);
                return redirect()->route('admin.configurations.admin_index')->with('success', __('common.config_add_success'));
            } else
            {
                return redirect()->route('admin.configurations.admin_index')->with('error', __('common.problem_in_form_submition'));
            }
        } else {
            return view('admin.configurations.admin_add');
        }
    }

    public function admin_edit(Request $request, $id) {
        $configuration = Configuration::findorFail($id);

        if($request->isMethod('post')) {

            $validation = $this->validate($request, [
                    'Configuration.name' => 'required|unique:configurations,name,'.$id,
                ]
            );

            $edit_configuration = [
                'name'                  => $request->input('Configuration.name'),
                'value'                 => $request->input('Configuration.value'),
                'title'                 => $request->input('Configuration.title'),
                'input_type'            => $request->input('Configuration.input_type'),
                'description'           => $request->input('Configuration.description'),
                'params'                => $request->input('Configuration.params'),
                'editable'              => $request->input('Configuration.editable') ? 1 : 0,
            ];

            $res = Configuration::where('id', '=', $id)->update($edit_configuration);

            if($res)
            {
                (new Notification())->send('ADMIN-UC', (int) $id);
                return redirect()->route('admin.configurations.admin_index')->with('success', __('common.config_update_success'));
            } else
            {
                return redirect()->route('admin.configurations.admin_index')->with('error', __('common.problem_in_form_submition'));
            }
        } else {
            return view('admin.configurations.admin_edit', compact('configuration'));
        }
    }

    public function admin_delete($id = NUll) {

        $configuration = Configuration::findorFail($id);
        $res = $configuration->delete();

        if($res)
        {
            // The deleted model still holds its title and key
            (new Notification())->send('ADMIN-DC', $configuration);
            return redirect()->route('admin.configurations.admin_index')->with('success', __('common.config_delete_success'));
        } else
        {
            return redirect()->route('admin.configurations.admin_index')->with('error', __('common.problem_in_form_submition'));
        }
    }

    /**
     * Admin moveup
     *
     * @param integer $id
     * @param integer $step
     * @return void
     * @access public
     */
    public function admin_moveup($id, $step = 1)
    {

        $configuration = new Configuration();
        $res = $configuration->moveUp($id, $step);
        if($res)
        {
            return redirect()->back()->with('success', __('common.Moved_up_success'));
        }
        else
        {
            return redirect()->back()->with('error', __('common.could_not_move_up'));
        }
    }

    /**
     * Admin moveup
     *
     * @param integer $id
     * @param integer $step
     * @return void
     * @access public
     */
    public function admin_movedown($id, $step = 1)
    {

        $configuration = new Configuration();
        $res = $configuration->moveDown($id, $step);
        if($res)
        {
            return redirect()->back()->with('success', __('common.Moved_down_success'));
        }
        else
        {
            return redirect()->back()->with('error', __('common.could_not_move_down'));
        }
    }

    /**
    * image save function
    *
    *
    **/
    private function __imageSave($request) {
        $fileNameArr = array();
        if(empty($request->file('Configuration')))
        {
            return $fileNameArr;
        }

        /* shared upload rule, checked for every file before anything is stored */
        \App\Rules\SafeUpload::assertFiles($request->file('Configuration'), 'media', 'Configuration');

        foreach($request->file('Configuration') as $imgKey => $imgValue)
        {
            if (empty($imgValue['value'])) {
                continue;
            }

            if (is_array($imgValue['value'])) {

                $fileFullName = array();
                foreach ($imgValue['value'] as $image) {
                    $fileFullName[] = \App\Support\SafeUploadStore::store($image, 'configuration-images');
                }

                $fileName = implode(",",$fileFullName);

            }else {

                $fileName = \App\Support\SafeUploadStore::store($imgValue['value'], 'configuration-images');

            }
                $fileNameArr[$imgKey] = $fileName;
        }
        return $fileNameArr;
    }

    /**
    * image save function For Prefix
    *
    *
    **/
    private function __imageSavePrefix($request, $key=Null) {
        $fileNameArr = array();
        if($key == Null || empty($request->file($key)))
        {
            return $fileNameArr;
        }

        /* shared upload rule, checked for every file before anything is stored */
        \App\Rules\SafeUpload::assertFiles($request->file($key), 'media', $key);

        foreach($request->file($key) as $imgKey => $imgValue)
        {
            if (is_array($imgValue)) {

                $fileFullName = array();
                foreach ($imgValue as $image) {
                    $fileFullName[] = \App\Support\SafeUploadStore::store($image, 'configuration-images');
                }

                $fileName = implode(",",$fileFullName);

            }else {
                $fileName = \App\Support\SafeUploadStore::store($imgValue, 'configuration-images');
            }
            $fileNameArr[$imgKey] = $fileName;
        }
        return $fileNameArr;
    }

    public function save_permalink(Request $request)
    {

        $permalink_selection    = $request->input('permalink_selection');
        if($permalink_selection == 'custom')
        {
            $permalink_selection    = $request->input('permalink_structure');
        }
        $configuration          = Configuration::where('name', '=', 'Permalink.settings')->update(['value' => $permalink_selection]);

        if($configuration)
        {
            return redirect()->back()->with('success', __('common.config_update_success'));
        }
        return redirect()->back()->with('error', __('common.problem_in_form_submition'));
    }

    public function remove_config_image($id, $image)
    {
        $config = Configuration::where('id', '=', $id)->first();
        $images = explode(",",$config->value);
        if(($key = array_search($image, $images)) !== false)
        {
            unset($images[$key]);
        }
        if(!empty($config->value) && Storage::exists('public/configuration-images/'.$image))
        {
            $images = explode(",",$config->value);
            if(($key = array_search($image, $images)) !== false)
            {
                unset($images[$key]);
            }
            Storage::delete('public/configuration-images/'.$image);
            $config->value = implode(',', $images);
            return $config->save();
        }
    }

    public function admin_reading(Request $request) {
        $page_title = $prefix = __('common.reading');
        $pages  = Page::all();
        $mainLanguageList = dzHelper::getMainLanguage();
        $mainLanguageListSort = dzHelper::getLanguageBySorting();
        if($request->isMethod('post')) {
            foreach ($request->input('Reading') as $key => $value) {
                $config = New Configuration();
                $config->saveConfig('Reading.'.$key, $value);
            }
            return redirect()->back()->with('success', __('common.config_update_success'));
        }

        $configurations = Configuration::select('id', 'name', 'value', 'title', 'description', 'input_type', 'editable', 'weight', 'params')->where('name', 'LIKE', $prefix.'%')->get();

        return view('admin.configurations.admin_reading_prefix', compact('page_title','prefix', 'pages', 'configurations','mainLanguageList','mainLanguageListSort'));
    }


    public function admin_settings(Request $request) {

        $page_title = $prefix = __('common.settings');

        if($request->isMethod('post')) {

            if($request->input('storage_link'))
            {
                $folderPath = public_path('storage');
                \Artisan::call('optimize:clear');

                if(is_dir($folderPath))
                {
                    return redirect()->back()->with('error', __('common.remove_storage_folder'));
                }

                \Artisan::call('storage:link');
            }

            if($request->input('clear_cache'))
            {
                \Artisan::call('optimize:clear');
            }

            if($request->input('admin_layout') || $request->input('admin_layout') == 0)
            {
                $config = New Configuration();
                $config->saveConfig('Settings.admin_layout', $request->input('admin_layout', 0));
                $config->saveConfig('Settings.admin_layout_options', json_encode(config('constants.dezThemeSet'.$request->input('admin_layout', 0))));
            }

            if($request->input('submit_type'))
            {
                $themeStyle['typography'] = $request->input('typography', 'poppins');
                $themeStyle['version'] = $request->input('theme_version', 'light');
                $themeStyle['layout'] = $request->input('theme_layout', 'vertical');
                $themeStyle['headerBg'] = $request->input('header_bg', 'color_1');
                $themeStyle['primary'] = $request->input('primary_bg', 'color_1');
                $themeStyle['navheaderBg'] = $request->input('navigation_header', 'color_1');
                $themeStyle['sidebarBg'] = $request->input('sidebar_bg', 'color_1');
                $themeStyle['sidebarStyle'] = $request->input('sidebar_style', 'full');
                $themeStyle['sidebarPosition'] = $request->input('sidebar_position', 'fixed');
                $themeStyle['headerPosition'] = $request->input('header_position', 'fixed');
                $themeStyle['containerLayout'] = $request->input('container_layout', 'full');
                $themeStyle['direction'] = $request->input('theme_direction', 'ltr');
                $config = New Configuration();
                $config->saveConfig('Settings.admin_layout_options', json_encode($themeStyle));
            }

            return redirect()->back()->with('success', __('common.settings_updated_success'));
        }
        
        $admin_layout_options = config('Settings.admin_layout_options') ? json_decode(config('Settings.admin_layout_options')) : json_decode(json_encode(config('constants.dezThemeSet0')));
        return view('admin.configurations.admin_settings', compact('page_title','prefix', 'admin_layout_options'));
    }

    public function make_slug(Request $request)
    {
        if($request->isMethod('post')) {
            $slug_text = $request->input('slug_text');
            if($slug_text)
            {
                $slug_text = preg_replace('#[ -]+#', '-', Str::of(strip_tags($slug_text))->trim());
                return Str::lower($slug_text);
            }
        }
        return false;
    }

    public function admin_site(Request $request, $prefix) {

        $page_title = $prefix;
        $roles = Role::get();
        $allinstalledlanguage = dzHelper::getLanguages();
        $alllanguages = config('lang.default');
        $installed_language = array_intersect_key($alllanguages,$allinstalledlanguage);

        return view('admin.configurations.admin_site', compact('page_title', 'prefix', 'roles','installed_language'));
    }

    public function admin_discussion(Request $request, $prefix) {

        $page_title = $prefix;
        return view('admin.configurations.admin_discussion', compact('page_title', 'prefix'));
    }

    public function admin_environment(Request $request, $prefix) {

        $page_title = $prefix;
        return view('admin.configurations.admin_environment', compact('page_title', 'prefix'));
    }

    public function save_config(Request $request, $prefix)
    {  
        if($request->isMethod('post')) {
            if ($prefix == 'Environment') {
                $this->save_env_config($request);    
            } 
            else {

                $config = New Configuration();
                $fileNameArr = $this->__imageSavePrefix($request,$prefix);
                foreach ($request->input($prefix) as $key => $value) {
                    if(array_key_exists($key, $fileNameArr))
                    {
                        $value = $fileNameArr[$key];
                    }
                    $config->saveConfig($prefix.'.'.$key, $value);
                }
            }

            return redirect()->back()->with('success', __('common.config_update_success'));
        }
        return redirect()->back()->with('error', __('common.problem_in_form_submition'));
    }

    public function date_time_format(Request $request)
    {
        if($request->isMethod('post')) {

            if($request->input('format'))
            {
                return date($request->input('format'));
            }
        }
        return;
    }

    public function upload_files(Request $request)
    {
        if($request->isMethod('post') && $request->hasFile('file')) {

            $error = \App\Rules\SafeUpload::check($request->file('file'), 'media');
            if ($error !== null) {
                return response()->json(['error' => $error], 422);
            }

            $fileName       = \Illuminate\Support\Str::limit(strip_tags($request->file('file')->getClientOriginalName()), 150, '');
            $size           = $request->file('file')->getSize();
            $timeStamp      = time();
            $fileFullName   = \App\Support\SafeUploadStore::store($request->file('file'), 'tempUpload');

            $tempProductFiles = array(
                "full_name" => $fileFullName,
                "name" => $fileName,
                "size" => $size,
                "path" => asset('storage/tempUpload/'.$fileFullName),
                "time" => Carbon::parse($timeStamp)->diffForHumans()
            );
            return response()->json(['success' => 'File uploaded successfully.', 'file' => $tempProductFiles]);
        }
        return response()->json(['error' => 'File upload failed.']);
    }

    public function remove_file(Request $request)
    {
        if($request->isMethod('post')) {

            if (\App\Support\SafeUploadStore::delete('tempUpload', $request->post('filename'))) {
                return response()->json(['msg' => 'File removed successfully.']);
            }

        }
        return response()->json(['msg' => 'File deleted failed.']);
    }

    /**
     * The one upload endpoint for every CKEditor instance (image dialog and
     * pasted/dropped images). Images only, through the shared upload rule.
     * Replies with the JSON CKEditor 4 expects, or with the dialog callback
     * when CKEditor sends CKEditorFuncNum.
     */
    public function ckeditor_uploads(Request $request)
    {
        $funcNum = $request->input('CKEditorFuncNum');
        $funcNum = (is_scalar($funcNum) && ctype_digit((string) $funcNum)) ? (int) $funcNum : null;

        $url = '';
        $fileName = '';
        $error = $request->hasFile('upload')
            ? \App\Rules\SafeUpload::check($request->file('upload'), 'image')
            : __('common.something_went_wrong');

        if ($error === null) {
            $fileName = \App\Support\SafeUploadStore::store($request->file('upload'), 'ckeditor-images', 'image');
            $url = asset('storage/ckeditor-images/'.$fileName);
        }

        if ($funcNum !== null) {
            $flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES;
            $script = '<script>window.parent.CKEDITOR.tools.callFunction('.$funcNum.', '.json_encode($url, $flags).', '.json_encode((string) $error, $flags).');</script>';

            return response($script, 200)->header('Content-Type', 'text/html; charset=utf-8');
        }

        if ($error !== null) {
            return response()->json(['uploaded' => 0, 'error' => ['message' => $error]], 422);
        }

        return response()->json(['uploaded' => 1, 'fileName' => $fileName, 'url' => $url]);
    }

    public function save_env_config(Request $request)
    {
        $results = 'Your .env file settings have been saved.';
        $envFilePath = base_path('.env');
        $envFileData = file($envFilePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $customKeysArr = $request->input('sms_custom_key', []);
        $customValuesArr = $request->input('sms_custom_value', []);

        $newEnvFileData = [];
        $existingKeys = [];

        // Step 1: Update existing keys (skip SMS_PARAM_* — handled below)
        foreach ($envFileData as $line) {
            list($envKey, $envValue) = explode('=', $line, 2);
            $envKey = trim($envKey);
            $existingKeys[$envKey] = true;

            // Skip all SMS_PARAM_* lines — rebuilt in Steps 2 & 3
            if (strpos($envKey, 'SMS_PARAM_') === 0) {
                continue;
            }

            if (strtolower($envKey) === 'app_name') {
                if ($request->has(strtolower($envKey))) {
                    $newEnvFileData[] = $envKey . '="' . $request->input(strtolower($envKey)) . '"';
                } else {
                    $newEnvFileData[] = $envKey . '="' . $envValue . '"';
                }
            } else {
                if ($request->has(strtolower($envKey))) {
                    $newEnvFileData[] = $envKey . '=' . $request->input(strtolower($envKey));
                } else {
                    $newEnvFileData[] = $envKey . '=' . $envValue;
                }
            }
        }

        // Step 2: Add 4 default SMS params
        foreach (['api_url', 'username', 'password', 'from'] as $param) {
            $envKey = 'SMS_PARAM_' . strtoupper($param);
            $requestKey = 'sms_param_' . $param;
            $value = $request->input($requestKey, '');
            $newEnvFileData[] = $envKey . '=' . $value;
        }

        // Step 3: Add custom SMS params (preserve case)
        if (is_array($customKeysArr)) {
            foreach ($customKeysArr as $i => $key) {
                $key = trim($key);
                if (!empty($key) && isset($customValuesArr[$i]) && !empty($customValuesArr[$i])) {
                    $newEnvFileData[] = 'SMS_PARAM_' . $key . '=' . $customValuesArr[$i];
                }
            }
        }

        $newEnvFileContent = implode("\n", $newEnvFileData);

        try {
            file_put_contents($envFilePath, $newEnvFileContent);
        } catch (Exception $e) {
            $results = 'Unable to save the .env file. Please create it manually.';
        }

        return $results;
    }

}
