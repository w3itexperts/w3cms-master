<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Traits\DzImportTrait;
use App\Models\BlogCategory;
use App\Models\Notification;
use App\Models\User;

class ToolsController extends Controller
{
	use DzImportTrait;

    public function export(Request $request)
    {

    	$page_title 	= __('common.export');
		$filename 		= 'w3cms-'.date('Y-M-d').'.xml';
		$categories 	= BlogCategory::get();
		$blogUsers 		= User::select('id', 'first_name', 'last_name', 'email')->has('blog')->get();
		$pageUsers 		= User::select('id', 'first_name', 'last_name', 'email')->has('page')->get();
		$blogStatus 	= config('blog.status');
		$pageStatus 	= config('page.status');

		if($request->isMethod('post'))
		{
			$response = $this->exportData($request, $filename);
			(new Notification())->send('ADMIN-EXML');

			return $response;
		}

	    return view('admin.tools.export', compact('page_title', 'categories', 'blogUsers', 'blogStatus', 'pageUsers', 'pageStatus'));
    }

    public function import(Request $request)
    {
    	$page_title 	= __('common.import');
    	$users 			= User::all();

    	if($request->isMethod('post'))
		{
            
			/*================ save uploaded file in folder and get xml ================*/
			$request->validate([
			    'xml_file' 	=> ['required', 'file', new \App\Rules\SafeUpload('import')],
			    'user_id' 	=> 'required'
			]);
			/* kept outside the public disk: an import file is not something visitors should be able to download */
			$path = $request->file('xml_file')->storeAs('system-import-data', 'w3cms-import.xml');
			$xml = @simplexml_load_file(storage_path('app/'.$path), 'SimpleXMLElement', LIBXML_NONET);
			if ($xml === false) {
				return redirect()->back()->with('error', __('common.something_went_wrong'));
			}
			$user_id = $request->user_id;
			/*================ save uploaded file in folder and get xml ================*/

			$message = $this->importData($xml, $user_id);
			(new Notification())->send('ADMIN-IXML');

	    	return redirect()->back()->with('success', $message);
		}

    	return view('admin.tools.import', compact('page_title', 'users'));
    }
}
