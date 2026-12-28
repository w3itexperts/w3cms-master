<?php

namespace Modules\CustomField\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Mail;

class ModuleController extends Controller
{
	use ValidatesRequests;

	function __construct()
	{
	}

	protected function __imageSave($request, $key='', $folder_name='', $old_img='')
	{
		$fileName = "";
		if($request->hasFile($key) && !empty($key) && !empty($folder_name)) { 
			/* shared upload rule: random name, extension from the detected type */
			$fileName = \App\Support\SafeUploadStore::store($request->file($key), $folder_name, 'media');
			\App\Support\SafeUploadStore::delete($folder_name, $old_img);
		}

		return $fileName;
	}
}
