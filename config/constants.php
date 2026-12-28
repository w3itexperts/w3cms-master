<?php



return [

	/*
	* Version of W3cms
	*/
	'version' => '3.0.0',

	/*
	* Default Image for user and category
	*/
	'user_default_img' => env('ASSET_URL').'/images/no-user.png',
	'category_default_img' => env('ASSET_URL').'/images/no-category.png',

	/*
	* Usage for super admin condition
	*/
	'roles' => array(
		'admin' => 'Super Admin'
	),

	/*
	* Default translable language
	*/
	'available_langs' => [
	  	'ar' => 'Arabic',
	    'de' => 'German',
	    'en' => 'English',
	    'es' => 'Spanish',
	    'et' => 'Estonian',
	    'fa' => 'Persian',
	    'fr' => 'French',
	    'gr' => 'Greek',
	    'hi' => 'Hindi',
	    'id' => 'Indonesian',
	    'it' => 'Italian',
	    'nl' => 'Dutch',
	    'pl' => 'Polish',
	    'pt' => 'Portuguese',
	    'pt-br' => 'Brazilian Portuguese',
	    'ro' => 'Romanian',
	    'ru' => 'Russian',
	    'th' => 'Thai',
	    'tr' => 'Turkish',
	    'zh-CN' => 'Chinese (Simplified)',
	    'zh-TW' => 'Chinese (Traditional)',
	],

	/*
	* for insert widget & sidebar Cpt at run time 
	* if not exist
	*/
	'default_cpts' => array(
		array(
			'blog' 		=> array(
				'title' => 'Widgets',
				'slug' => 'widgets',
				'status' => 1,
				'post_type' => 'cpt',
				'visibility' => 'pu',
			),
			'cpt' 		=> array(
				'cpt_label' => 'Widgets',
				'cpt_name' => 'widgets' ,
				'cpt_singular_name' => 'Widget',
				'cpt_description' => '',
				'cpt_public' => 1,
				'cpt_show_ui' => 1,
				'cpt_show_in_menu' => 0,
				'cpt_icon_slug' => '',
				'cpt_supports' => 'a:3:{i:0;s:5:"Title";i:1;s:6:"Editor";i:2;s:4:"Slug";}',
				'cpt_builtin_taxonomies' => 'a:1:{i:0;s:10:"Categories";}',
			)
		),
		array(
			'blog' 		=> array(
				'title' => 'Sidebars',
				'slug' => 'sidebars',
				'status' => 1,
				'post_type' => 'cpt',
				'visibility' => 'pu',
			),
			'cpt' 		=> array(
				'cpt_label' => 'Sidebars',
				'cpt_name' => 'sidebars' ,
				'cpt_singular_name' => 'Sidebar',
				'cpt_description' => '',
				'cpt_public' => 1,
				'cpt_show_ui' => 1,
				'cpt_show_in_menu' => 0,
				'cpt_icon_slug' => '',
				'cpt_supports' => 'a:3:{i:0;s:5:"Title";i:1;s:6:"Editor";i:2;s:4:"Slug";}',
				'cpt_builtin_taxonomies' => 'a:1:{i:0;s:10:"Categories";}',
			)
		),
	),

	/*
	|--------------------------------------------------------------------------
	| Permalink Option Format
	|--------------------------------------------------------------------------
	|
	| These configuration options determine permalink option.
	|
	*/
	'routesType' => array(
		'Plain'             => '',
		'DayName'           => '/%year%/%month%/%day%/%slug%/',
		'MonthName'         => '/%year%/%month%/%slug%/',
		'Numeric'           => '/archives/%post_id%',
		'PostName'          => '/%slug%/',
		'CustomeStructure'  => 'custom',
    ),
	
	'post_formats' => array(
		'0' 		=> 'Standard',
		'aside' 	=> 'Aside',
		'chat' 		=> 'Chat',
		'gallery' 	=> 'Gallery',
		'link' 		=> 'Link',
		'image' 	=> 'Image',
		'quote' 	=> 'Quote',
		'status' 	=> 'Status',
		'video' 	=> 'Video',
		'audio' 	=> 'Audio',
    ),

	/*
	|--------------------------------------------------------------------------
	| Discussion Comment Cookie
	|--------------------------------------------------------------------------
	|
	| These configuration options determine hash cookie.
	|
	*/
	'comment_cookie_hash' => md5(env('APP_URL')),

	/*
	|--------------------------------------------------------------------------
	| Super Admin Id
	|--------------------------------------------------------------------------
	|
	| These configuration options determine superadmin user id.
	|
	*/
	'superadmin' => '1',

	/* Admin theme layouts start */
	'dezThemeSet0' => array( /* Default Theme */
		'typography' => "roboto",
		'version' => "light",
		'layout' => "vertical",
		'headerBg' => "color_1",
		'primary' => "color_2",
		'navheaderBg' => "color_1",
		'sidebarBg' => "color_1",
		'sidebarStyle' => "full",
		'sidebarPosition' => "fixed",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),

	'dezThemeSet1' => array(
		'typography' => "poppins",
		'version' => "light",
		'layout' => "vertical",
		'primary' => "color_15",
		'headerBg' => "color_1",
		'navheaderBg' => "color_13",
		'sidebarBg' => "color_13",
		'sidebarStyle' => "full",
		'sidebarPosition' => "fixed",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),

	'dezThemeSet2' => array(
		'typography' => "poppins",
		'version' => "light",
		'layout' => "vertical",
		'primary' => "color_7",
		'headerBg' => "color_1",
		'navheaderBg' => "color_7",
		'sidebarBg' => "color_1",
		'sidebarStyle' => "modern",
		'sidebarPosition' => "static",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),


	'dezThemeSet3' => array(
		'typography' => "poppins",
		'version' => "light",
		'layout' => "horizontal",
		'primary' => "color_3",
		'headerBg' => "color_1",
		'navheaderBg' => "color_1",
		'sidebarBg' => "color_3",
		'sidebarStyle' => "full",
		'sidebarPosition' => "fixed",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),

	'dezThemeSet4' => array(
		'typography' => "poppins",
		'version' => "light",
		'layout' => "vertical",
		'primary' => "color_9",
		'headerBg' => "color_9",
		'navheaderBg' => "color_9",
		'sidebarBg' => "color_1",
		'sidebarStyle' => "compact",
		'sidebarPosition' => "fixed",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),

	'dezThemeSet5' => array(
		'typography' => "poppins",
		'version' => "light",
		'layout' => "vertical",
		'primary' => "color_7",
		'headerBg' => "color_1",
		'navheaderBg' => "color_7",
		'sidebarBg' => "color_7",
		'sidebarStyle' => "icon-hover",
		'sidebarPosition' => "fixed",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),

	'dezThemeSet6' => array(
		'typography' => "poppins",
		'version' => "light",
		'layout' => "vertical",
		'primary' => "color_3",
		'headerBg' => "color_3",
		'navheaderBg' => "color_1",
		'sidebarBg' => "color_1",
		'sidebarStyle' => "mini",
		'sidebarPosition' => "fixed",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),

	'dezThemeSet7' => array(
		'typography' => "poppins",
		'version' => "light",
		'layout' => "vertical",
		'primary' => "color_2",
		'headerBg' => "color_1",
		'navheaderBg' => "color_2",
		'sidebarBg' => "color_2",
		'sidebarStyle' => "mini",
		'sidebarPosition' => "fixed",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),

	'dezThemeSet8' => array(
		'typography' => "poppins",
		'version' => "light",
		'layout' => "vertical",
		'primary' => "color_2",
		'headerBg' => "color_14",
		'navheaderBg' => "color_14",
		'sidebarBg' => "color_2",
		'sidebarStyle' => "full",
		'sidebarPosition' => "fixed",
		'headerPosition' => "fixed",
		'containerLayout' => "full",
		'direction' => 'ltr'
	),
	/* Admin theme layouts end */

	'cf_settings' => array(
        'Admin' => array(
            'roles' => 'Role',
            'users' => 'User',
        ),
        'Blogs' => array(
			'blogs'	=> 'Blogs',
			'blog_categories'	=> 'Blog Categories',
		),
        'Pages' => array(
			'pages'	=> 'Pages',
		),
        'Leads' => array(
			'leads'	=> 'Leads',
		),
		
    ),

	'custom_field_input_types' => array(
		'text' => 'Text',
		'textarea' => 'Textarea',
		'radio' => 'Radio',
		'checkbox' => 'Checkbox',
		'checkbox_multi' => 'Checkbox Multi',
		'select' => 'Select',
		'multi_select' => 'Multi Select',
		'color' => 'Color',
		'date' => 'Date',
		'media' => 'Media',
		'gallery' => 'Gallery',
		'password' => 'Password',
		'editor' => 'Editor',
		'group' => 'Group',
		'switch' => 'Switch',
    ),



	'themes_api' => env('W3CMS_THEMES_API', 'https://w3cms.in/api/api/themes'),
	'modules_api' => env('W3CMS_MODULES_API', 'https://w3cms.in/api/api/modules'),
	'app_detail_api' => env('W3CMS_APP_DETAIL_API', 'https://w3cms.in/api/api/app_detail'),
    'language_api' => 'https://w3cms.in/api/get-language-file/',
    'client_information_api' => 'https://w3cms.in/api/client-information-api/',
];
