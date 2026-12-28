<?php

/*
 * Notification events of W3CPT and their default texts.
 *
 * Read by App\Support\NotificationInstaller on install, update and uninstall. A code that is already
 * in the database is skipped, so texts edited in the admin are kept.
 *
 *   'CODE' => [
 *       'title'     => shown in the admin,
 *       'model'     => key of the placeholders (table_model),
 *       'types'     => channels that are on: 1 email, 2 web, 3 SMS (default '1,2'),
 *       'private'   => true for OTPs: never stored or listed, cannot be switched off,
 *       'templates' => [1 => email, 2 => web, 3 => SMS (subject = DLT content id, optional)],
 *   ]
 *
 * Add, update and delete of a blog are Core events (BLOG-*), because Core's blog screens send them too.
 *
 * Codes are unique across Core and all modules. Never rename a code that was released.
 */

return [
	'events' => [
		'CPT-CNPT' => [
			'title' => 'Create New Post Type',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Created New Post Type #POSTTYPETITLE#',
					'content' => '<p>New post type created by: #USERNAME#</p>

<h3>#POSTTYPETITLE#</h3>

<p>#POSTTYPECONTENT#</p>',
				],
			],
		],
		'CPT-UPT' => [
			'title' => 'Update Post Type',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Post Type #POSTTYPETITLE#',
					'content' => '<p>Post type updated by: #USERNAME#</p>

<h3>#POSTTYPETITLE#</h3>

<p>#POSTTYPECONTENT#</p>',
				],
			],
		],
		'CPT-TPT' => [
			'title' => 'Trash Post Type',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Trashed Post Type #POSTTYPETITLE#',
					'content' => '<p>Post type trashed by: #USERNAME#</p>

<h3>#POSTTYPETITLE#</h3>

<p>#POSTTYPECONTENT#</p>',
				],
			],
		],
		'CPT-DPT' => [
			'title' => 'Delete Post Type',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Post Type #POSTTYPETITLE#',
					'content' => '<p>Post type deleted by: #USERNAME#</p>

<h3>#POSTTYPETITLE#</h3>

<p>#POSTTYPECONTENT#</p>',
				],
			],
		],
		'CPT-CNT' => [
			'title' => 'Create New Taxonomy',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Created New Taxonomy #TAXONOMYTITLE#',
					'content' => '<p>Taxonomy created by: #USERNAME#</p>

<h3>#TAXONOMYTITLE#</h3>

<p>#TAXONOMYCONTENT#</p>',
				],
			],
		],
		'CPT-UT' => [
			'title' => 'Update Taxonomy',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Taxonomy #TAXONOMYTITLE#',
					'content' => '<p>Taxonomy updated by: #USERNAME#</p>

<h3>#TAXONOMYTITLE#</h3>

<p>#TAXONOMYCONTENT#</p>',
				],
			],
		],
		'CPT-TT' => [
			'title' => 'Trash Taxonomy',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Trashed Taxonomy #TAXONOMYTITLE#',
					'content' => '<p>Taxonomy trashed by: #USERNAME#</p>

<h3>#TAXONOMYTITLE#</h3>

<p>#TAXONOMYCONTENT#</p>',
				],
			],
		],
		'CPT-DT' => [
			'title' => 'Delete Taxonomy',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Taxonomy #TAXONOMYTITLE#',
					'content' => '<p>Taxonomy deleted by: #USERNAME#</p>

<h3>#TAXONOMYTITLE#</h3>

<p>#TAXONOMYCONTENT#</p>',
				],
			],
		],
	],
];
