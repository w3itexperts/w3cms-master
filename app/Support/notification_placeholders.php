<?php

/*
 * Placeholders of Core's own notification events.
 *
 * models.<table_model>:
 *   class         model that holds the record
 *   with          relations to load (optional)
 *   where         extra conditions (optional)
 *   placeholders  '#TOKEN#' => field ('name' or 'relation.name') or value ([Class, 'method'] called with the record),
 *                 guideline, html => true when the value is trusted HTML (everything else is escaped)
 *
 * #USERNAME# (the person who did the action) and the site placeholders work in every event.
 */

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Comment;
use App\Models\Configuration;
use App\Models\Contact;
use App\Models\Notification;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;

return [
	'models' => [
		'User' => [
			'icon' => 'icon-user',
			'class' => User::class,
			'placeholders' => [
				'#FULLNAME#'  => ['field' => 'full_name', 'guideline' => 'Name can display with this placeholder.'],
				'#EMAIL#'     => ['field' => 'email', 'guideline' => 'Email can display with this placeholder.'],
				'#FIRSTNAME#' => ['field' => 'first_name', 'guideline' => 'Firstname can display with this placeholder.'],
				'#LASTNAME#'  => ['field' => 'last_name', 'guideline' => 'Lastname can display with this placeholder.'],
				'#PASSWORD#'  => ['guideline' => 'New password. Works only in events sent at the moment the password is set.'],
				'#ROLE#'      => ['value' => [Notification::class, 'userRoles'], 'guideline' => 'User role can display with this placeholder.'],
				'#PROFILE#'   => ['value' => [Notification::class, 'userPicture'], 'html' => true, 'guideline' => 'User profile can display with this placeholder.'],
			],
		],
		'Role' => [
			'icon' => 'icon-shield',
			'class' => Role::class,
			'placeholders' => [
				'#NAME#' => ['field' => 'name', 'guideline' => 'Role name can display with this placeholder.'],
			],
		],
		'Tool' => [
			'icon' => 'icon-wrench',
			'placeholders' => [],
		],
		'Contact' => [
			'icon' => 'icon-mail',
			'class' => Contact::class,
			'placeholders' => [
				'#FIRSTNAME#'   => ['field' => 'first_name', 'guideline' => 'Contact First name can display with this placeholder.'],
				'#LASTNAME#'    => ['field' => 'last_name', 'guideline' => 'Contact Last name can display with this placeholder.'],
				'#EMAIL#'       => ['field' => 'email', 'guideline' => 'Contact user email can display with this placeholder.'],
				'#PHONENUMBER#' => ['field' => 'phone_number', 'guideline' => 'Contact user phone number can display with this placeholder.'],
				'#MESSAGE#'     => ['field' => 'message', 'guideline' => 'Contact user message can display with this placeholder.'],
			],
		],
		'Subscribe' => [
			'placeholders' => [],
		],
		'Blog' => [
			'icon' => 'icon-book-text',
			'class' => Blog::class,
			'placeholders' => [
				'#BLOGTITLE#'       => ['field' => 'title', 'guideline' => 'Blog title can display with this placeholder.'],
				'#BLOGCONTENT#'     => ['field' => 'content', 'html' => true, 'guideline' => 'Blog content can display with this placeholder.'],
				'#TAXONOMYTITLE#'   => ['field' => 'title', 'guideline' => 'Taxonomy title can display with this placeholder.'],
				'#TAXONOMYCONTENT#' => ['field' => 'content', 'html' => true, 'guideline' => 'Taxonomy content can display with this placeholder.'],
				'#POSTTYPETITLE#'   => ['field' => 'title', 'guideline' => 'Post type title can display with this placeholder.'],
				'#POSTTYPECONTENT#' => ['field' => 'content', 'html' => true, 'guideline' => 'Post type content can display with this placeholder.'],
			],
		],
		'BlogCategory' => [
			'icon' => 'icon-folder',
			'class' => BlogCategory::class,
			'placeholders' => [
				'#BLOGCATEGORYTITLE#'   => ['field' => 'title', 'guideline' => 'Blog category title can display with this placeholder.'],
				'#BLOGCATEGORYCONTENT#' => ['field' => 'description', 'html' => true, 'guideline' => 'Blog category content can display with this placeholder.'],
			],
		],
		'BlogTag' => [
			'icon' => 'icon-tag',
			'class' => BlogTag::class,
			'placeholders' => [
				'#BLOGTAGTITLE#' => ['field' => 'title', 'guideline' => 'Blog tag title can display with this placeholder.'],
			],
		],
		'Comment' => [
			'icon' => 'icon-message-square-text',
			'class' => Comment::class,
			'with'  => ['blog'],
			'where' => ['object_type' => 1],
			'placeholders' => [
				// A visitor writes the comment, so the name is the commenter and not the logged-in user.
				'#USERNAME#'    => ['field' => 'commenter', 'guideline' => 'Username can display with this placeholder.'],
				'#BLOGCOMMENT#' => ['field' => 'comment', 'guideline' => 'Blog comment can display with this placeholder.'],
				'#BLOGTITLE#'   => ['field' => 'blog.title', 'guideline' => 'Blog title can display with this placeholder.'],
			],
		],
		'Page' => [
			'icon' => 'icon-file-text',
			'class' => Page::class,
			'placeholders' => [
				'#PAGETITLE#'   => ['field' => 'title', 'guideline' => 'Page title can display with this placeholder.'],
				'#PAGECONTENT#' => ['field' => 'content', 'html' => true, 'guideline' => 'Page content can display with this placeholder.'],
			],
		],
		// The setting's value is left out on purpose: it can be a password or an API key.
		'Configuration' => [
			'icon' => 'icon-settings',
			'class' => Configuration::class,
			'placeholders' => [
				'#CONFIGTITLE#' => ['field' => 'title', 'guideline' => 'Setting title can display with this placeholder.'],
				'#CONFIGNAME#'  => ['field' => 'name', 'guideline' => 'Setting key can display with this placeholder.'],
			],
		],
	],
];
