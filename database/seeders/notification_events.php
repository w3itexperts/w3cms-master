<?php

/*
 * Notification events of Core and their default texts.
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
 * Codes are unique across Core and all modules. Never rename a code that was released.
 */

return [
	'events' => [
		'BLOG-ANB' => [
			'title' => 'Add New Blog',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Created New Blog #BLOGTITLE#',
					'content' => '<p>New blog created by: #USERNAME#</p>

<h3>#BLOGTITLE#</h3>

<p>#BLOGCONTENT#</p>',
				],
			],
		],
		'BLOG-UB' => [
			'title' => 'Update Blog',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Blog #BLOGTITLE#',
					'content' => '<p>Blog updated by: #USERNAME#</p>

<h3>#BLOGTITLE#</h3>
#BLOGCONTENT#',
				],
			],
		],
		'BLOG-DB' => [
			'title' => 'Delete Blog',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Blog #BLOGTITLE#',
					'content' => '<p>Blog deleted by: #USERNAME#</p>

<h3>#BLOGTITLE#</h3>

<p>#BLOGCONTENT#</p>',
				],
			],
		],
		'BLOG-TB' => [
			'title' => 'Trash Blog',
			'model' => 'Blog',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Trashed Blog #BLOGTITLE#',
					'content' => '<p>Blog trashed by: #USERNAME#</p>

<h3>#BLOGTITLE#</h3>

<p>#BLOGCONTENT#</p>',
				],
			],
		],
		'BLOG-ANBC' => [
			'title' => 'Add New Blog Category',
			'model' => 'BlogCategory',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: New Blog Category Added #BLOGCATEGORYTITLE#',
					'content' => '<p>New blog category added by: #USERNAME#</p>

<h3>#BLOGCATEGORYTITLE#</h3>

<p>#BLOGCATEGORYCONTENT#</p>',
				],
			],
		],
		'BLOG-UBCAT' => [
			'title' => 'Update Blog Category',
			'model' => 'BlogCategory',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Blog Category #BLOGCATEGORYTITLE#',
					'content' => '<p>Blog category updated by: #USERNAME#</p>

<h3>#BLOGCATEGORYTITLE#</h3>

<p>#BLOGCATEGORYCONTENT#</p>',
				],
			],
		],
		'BLOG-DBCAT' => [
			'title' => 'Delete Blog Category',
			'model' => 'BlogCategory',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Blog Category #BLOGCATEGORYTITLE#',
					'content' => '<p>Blog category deleted by: #USERNAME#</p>

<h3>#BLOGCATEGORYTITLE#</h3>

<p>#BLOGCATEGORYCONTENT#</p>',
				],
			],
		],
		'BLOG-ANBT' => [
			'title' => 'Add New Blog Tag',
			'model' => 'BlogTag',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: New Blog Tag Added #BLOGTAGTITLE#',
					'content' => '<p>New blog tag added by: #USERNAME#</p>

<h3>#BLOGTAGTITLE#</h3>',
				],
			],
		],
		'BLOG-UBT' => [
			'title' => 'Update Blog Tag',
			'model' => 'BlogTag',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Blog Tag #BLOGTAGTITLE#',
					'content' => '<p>Blog tag updated by: #USERNAME#</p>

<h3>#BLOGTAGTITLE#</h3>',
				],
			],
		],
		'BLOG-DBT' => [
			'title' => 'Delete Blog Tag',
			'model' => 'BlogTag',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Blog Tag #BLOGTAGTITLE#',
					'content' => '<p>Blog tag deleted by: #USERNAME#</p>

<h3>#BLOGTAGTITLE#</h3>',
				],
			],
		],
		'BLOG-NBC' => [
			'title' => 'New Blog Comment',
			'model' => 'Comment',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Blog New Comment #BLOGTITLE#',
					'content' => '<p>Blog new comment by: #USERNAME#</p>

<h3>#BLOGTITLE#</h3>

<p>#BLOGCOMMENT#</p>',
				],
			],
		],
		'BLOG-UBC' => [
			'title' => 'Update Blog Comment',
			'model' => 'Comment',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Blog Comment #BLOGTITLE#',
					'content' => '<p>Blog comment updated by: #USERNAME#</p>

<h3>#BLOGTITLE#</h3>

<p>#BLOGCOMMENT#</p>',
				],
			],
		],
		'BLOG-TBC' => [
			'title' => 'Trash Blog Comment',
			'model' => 'Comment',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Trashed Blog Comment #BLOGTITLE#',
					'content' => '<p>Blog comment trashed by: #USERNAME#</p>

<h3>#BLOGTITLE#</h3>

<p>#BLOGCOMMENT#</p>',
				],
			],
		],
		'BLOG-BCD' => [
			'title' => 'Delete Blog Comment',
			'model' => 'Comment',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Blog Comment #BLOGTITLE#',
					'content' => '<p>Blog comment deleted by: #USERNAME#</p>

<h3>#BLOGTITLE#</h3>

<p>#BLOGCOMMENT#</p>',
				],
			],
		],
		'PAGE-ANP' => [
			'title' => 'Add New Page',
			'model' => 'Page',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Added New Page #PAGETITLE#',
					'content' => '<p>New page added by: #USERNAME#</p>

<h3>#PAGETITLE#</h3>

<p>#PAGECONTENT#</p>',
				],
			],
		],
		'PAGE-UP' => [
			'title' => 'Update Page',
			'model' => 'Page',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Page #PAGETITLE#',
					'content' => '<p>Page updated by: #USERNAME#</p>

<h3>#PAGETITLE#</h3>',
				],
			],
		],
		'PAGE-TP' => [
			'title' => 'Trash Page',
			'model' => 'Page',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Trashed Page #PAGETITLE#',
					'content' => '<p>Page trashed by: #USERNAME#</p>

<h3>#PAGETITLE#</h3>

<p>#PAGECONTENT#</p>',
				],
			],
		],
		'PAGE-DP' => [
			'title' => 'Delete Page',
			'model' => 'Page',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Page #PAGETITLE#',
					'content' => '<p>Page deleted by: #USERNAME#</p>

<h3>#PAGETITLE#</h3>

<p>#PAGECONTENT#</p>',
				],
			],
		],
		'ADMIN-ANU' => [
			'title' => 'Add New User',
			'model' => 'User',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Added New User #FULLNAME#',
					'content' => '<p>New user created by: #USERNAME#</p>

<p>#PROFILE#<br />
Name: #FULLNAME#<br />
Email: #EMAIL#<br />
User Role: #ROLE#</p>',
				],
			],
		],
		'ADMIN-UP' => [
			'title' => 'Update User',
			'model' => 'User',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated User #FULLNAME#',
					'content' => '<p>User updated by: #USERNAME#</p>

<p>#PROFILE#<br />
Name: #FULLNAME#<br />
Email: #EMAIL#</p>',
				],
			],
		],
		'ADMIN-DU' => [
			'title' => 'Delete User',
			'model' => 'User',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted User',
					'content' => '<p>User deleted by: #USERNAME#</p>

<p>#PROFILE#<br />
Name: #FULLNAME#<br />
Email: #EMAIL#<br />
User Role: #ROLE#</p>',
				],
			],
		],
		'ADMIN-UUPASS' => [
			'title' => 'Update User Password',
			'model' => 'User',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated User Password',
					'content' => '<p>User password Updated by: #USERNAME#</p>
#PROFILE#<br />
Name: #FULLNAME#<br />
Email: #EMAIL#',
				],
			],
		],
		'ADMIN-AUR' => [
			'title' => 'Assign User Role',
			'model' => 'User',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Role Assigned To User #FULLNAME#',
					'content' => '<p>Role assigned by: #USERNAME#</p>

<p>Name: #FULLNAME#<br />
Email: #EMAIL#<br />
User Role: #ROLE#</p>',
				],
			],
		],
		'ADMIN-ANR' => [
			'title' => 'Add New Role',
			'model' => 'Role',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Created New Role',
					'content' => '<p>Role created by: #USERNAME#</p>

<p>Role Name: #NAME#</p>',
				],
			],
		],
		'ADMIN-UR' => [
			'title' => 'Update Role',
			'model' => 'Role',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Role',
					'content' => '<p>Role updated by: #USERNAME#</p>

<p>Role Name: #NAME#</p>',
				],
			],
		],
		'ADMIN-DR' => [
			'title' => 'Delete Role',
			'model' => 'Role',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Role',
					'content' => '<p>Role deleted by: #USERNAME#</p>

<p>Role Name: #NAME#</p>',
				],
			],
		],
		'Admin-CFI' => [
			'title' => 'Contact Form Inquery',
			'model' => 'Contact',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: A Person Want to Contact',
					'content' => '<h3>A Person Want to Contact you -</h3>

<p>Name: #FIRSTNAME# #LASTNAME#</p>

<p>Email : #EMAIL#</p>

<p>Phone Number : #PHONENUMBER#</p>

<p>Message : #MESSAGE#</p>',
				],
			],
		],

		// Permission changes and XML tools: web only, one email per click would be too many.
		'ACL-STP' => [
			'title' => 'Sync Temp Permission',
			'model' => 'Role',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Temp Permissions Synced',
					'content' => 'Temp permissions synced by: #USERNAME#',
				],
			],
		],
		'ACL-AAP' => [
			'title' => 'Add All Permission',
			'model' => 'Role',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: New Permissions Added',
					'content' => 'New permissions added by: #USERNAME#',
				],
			],
		],
		'ACL-MRAP' => [
			'title' => 'Manage Role All Permission',
			'model' => 'Role',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: All Permissions Changed For Role #NAME#',
					'content' => 'All permissions of a role changed by: #USERNAME#<br />Role : #NAME#',
				],
			],
		],
		'ACL-MRP' => [
			'title' => 'Manage Role Permission',
			'model' => 'Role',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Permission Changed For Role #NAME#',
					'content' => 'Permission of a role changed by: #USERNAME#<br />Role : #NAME#',
				],
			],
		],
		'ACL-MUP' => [
			'title' => 'Manage User Permission',
			'model' => 'User',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Permission Changed For User #FULLNAME#',
					'content' => 'Permission of a user changed by: #USERNAME#<br />User : #FULLNAME#',
				],
			],
		],
		'ACL-DUP' => [
			'title' => 'Delete User Permission',
			'model' => 'User',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Permission Removed From User #FULLNAME#',
					'content' => 'Permission of a user removed by: #USERNAME#<br />User : #FULLNAME#',
				],
			],
		],
		'ACL-MUAP' => [
			'title' => 'Manage User All Permission',
			'model' => 'User',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: All Permissions Changed For User #FULLNAME#',
					'content' => 'All permissions of a user changed by: #USERNAME#<br />User : #FULLNAME#',
				],
			],
		],
		'ADMIN-EXML' => [
			'title' => 'Export XML',
			'model' => 'Tool',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: XML Exported',
					'content' => 'XML exported by: #USERNAME#',
				],
			],
		],
		'ADMIN-IXML' => [
			'title' => 'Import XML',
			'model' => 'Tool',
			'types' => '2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: XML Imported',
					'content' => 'XML imported by: #USERNAME#',
				],
			],
		],

		'ADMIN-NC' => [
			'title' => 'New Configuration',
			'model' => 'Configuration',
			'types' => '1,2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: New Configuration #CONFIGTITLE#',
					'content' => 'Configuration added by: #USERNAME#<br />#CONFIGTITLE# #CONFIGNAME#',
				],
			],
		],
		'ADMIN-UC' => [
			'title' => 'Update Configuration',
			'model' => 'Configuration',
			'types' => '1,2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Updated Configuration #CONFIGTITLE#',
					'content' => 'Configuration updated by: #USERNAME#<br />#CONFIGTITLE# #CONFIGNAME#',
				],
			],
		],
		'ADMIN-DC' => [
			'title' => 'Delete Configuration',
			'model' => 'Configuration',
			'types' => '1,2',
			'templates' => [
				1 => [
					'subject' => 'W3CMS: Deleted Configuration #CONFIGTITLE#',
					'content' => 'Configuration deleted by: #USERNAME#<br />#CONFIGTITLE# #CONFIGNAME#',
				],
			],
		],
	],
];
