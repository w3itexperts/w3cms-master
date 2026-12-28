<?php

return [
    'name' => 'AppManager',

    'marketplace_api' => [
        'force_https' => env('APPMANAGER_MARKETPLACE_FORCE_HTTPS', true),
    ],

    'w3app_types' => [
        'M' => 'Module',
        'T' => 'Website Theme',
        'A' => 'Admin Theme',
        'S' => 'Solution',
    ],

    'file_types' => [
        'screenshot' => 'Screenshot',
        'documentation' => 'Documentation',
        'video' => 'Video',
        'archive' => 'Archive',
        'other' => 'Other',
    ],

    'file_type_badges' => [
        'screenshot' => 'bg-info-subtle text-info',
        'documentation' => 'bg-primary-subtle text-primary',
        'video' => 'bg-warning-subtle text-warning',
        'archive' => 'bg-secondary-subtle text-secondary',
        'other' => 'bg-light text-muted',
    ],

    'installation_status' => [
        'active' => 'Active',
        'disabled' => 'Disabled',
        'uninstalled' => 'Uninstalled',
    ],

    'installation_status_badges' => [
        'active' => 'bg-success-subtle text-success',
        'disabled' => 'bg-warning-subtle text-warning',
        'uninstalled' => 'bg-secondary-subtle text-secondary',
    ],

    'w3app_type_badges' => [
        'M' => 'bg-primary-subtle text-primary',
        'T' => 'bg-success-subtle text-success',
        'A' => 'bg-warning-subtle text-warning',
        'S' => 'bg-info-subtle text-info',
    ],

    'w3app_status' => [
        'P' => 'Planning Mode',
        'D' => 'Development Mode',
        'TM' => 'Testing Mode',
        'L' => 'Live',
    ],

    'w3app_status_badges' => [
        'P' => 'bg-secondary-subtle text-secondary',
        'D' => 'bg-info-subtle text-info',
        'TM' => 'bg-warning-subtle text-warning',
        'L' => 'bg-success-subtle text-success',
    ],

    'technology_platform' => [
        'L' => 'Laravel',
        'PD' => 'Python Django',
        'C' => 'CodeIgniter',
        'Ck' => 'CakePHP',
    ],

    'development_status_labels' => [
        'P' => 'Planning',
        'D' => 'In Development',
        'TM' => 'Testing',
        'L' => 'Released',
    ],

    'development_status_badges' => [
        'P' => 'bg-secondary-subtle text-secondary',
        'D' => 'bg-info-subtle text-info',
        'TM' => 'bg-warning-subtle text-warning',
        'L' => 'bg-success-subtle text-success',
    ],

    'release_type' => [
        'major' => 'Major',
        'minor' => 'Minor',
        'patch' => 'Patch',
    ],

    'release_type_badges' => [
        'major' => 'bg-primary-subtle text-primary',
        'minor' => 'bg-success-subtle text-success',
        'patch' => 'w3ver-badge-patch',
    ],

    'release_status' => [
        1 => 'Published',
        2 => 'Draft',
        3 => 'Review',
        4 => 'Approved',
        5 => 'Rejected',
    ],

    'release_status_badges' => [
        1 => 'w3ver-badge-released',
        2 => 'w3ver-badge-draft',
        3 => 'w3ver-badge-progress',
        4 => 'bg-success-subtle text-success',
        5 => 'bg-danger-subtle text-danger',
    ],

    'author_type' => [
        'individual' => 'Individual',
        'company' => 'Company',
        'w3cms' => 'W3CMS',
    ],

    'dependency_type' => [
        'R' => 'Required',
        'O' => 'Optional',
        'C' => 'Conflict',
    ],

    'dependency_type_badges' => [
        'R' => 'bg-danger-subtle text-danger',
        'O' => 'bg-primary-subtle text-primary',
        'C' => 'bg-warning-subtle text-warning',
    ],

    'submission_review_status' => [
        1 => 'Pending',
        2 => 'In Review',
        3 => 'Approved',
        4 => 'Rejected',
        5 => 'Changes Requested',
    ],

    'submission_review_status_badges' => [
        1 => 'bg-warning-subtle text-warning',
        2 => 'bg-info-subtle text-info',
        3 => 'bg-success-subtle text-success',
        4 => 'bg-danger-subtle text-danger',
        5 => 'bg-secondary-subtle text-secondary',
    ],

    'submission_review_type' => [
        1 => 'Initial',
        2 => 'Version',
        3 => 'Security',
        4 => 'Update',
    ],

    'user_review_status' => [
        1 => 'Approved',
        2 => 'Pending',
        3 => 'Rejected',
        4 => 'Hidden',
    ],

    'user_review_status_badges' => [
        1 => 'bg-success-subtle text-success',
        2 => 'bg-warning-subtle text-warning',
        3 => 'bg-danger-subtle text-danger',
        4 => 'bg-secondary-subtle text-secondary',
    ],

    'category_scope' => [
        'ALL' => 'All W3App types',
        'M' => 'Modules',
        'T' => 'Website Themes',
        'A' => 'Admin Themes',
        'S' => 'Solutions',
    ],

    'permission_description' => [
        'AppManager > Admin > DashboardController > index' => 'View the W3Apps analytics and reports dashboard.',
        'AppManager > Admin > W3appsController > index' => 'View the catalog list of all W3Apps.',
        'AppManager > Admin > W3appsController > create' => 'Open the add W3App wizard.',
        'AppManager > Admin > W3appsController > store' => 'Save a new W3App from the wizard.',
        'AppManager > Admin > W3appsController > saveWizardStep' => 'Save an individual step of the W3App wizard.',
        'AppManager > Admin > W3appsController > saveWizardDraft' => 'Save the W3App wizard as a draft with current progress.',
        'AppManager > Admin > W3appsController > completeWizard' => 'Complete and publish a W3App from the wizard.',
        'AppManager > Admin > W3appsController > edit' => 'Open the edit W3App wizard.',
        'AppManager > Admin > W3appsController > update' => 'Save changes to an existing W3App.',
        'AppManager > Admin > W3appsController > view' => 'View W3App detail in the marketplace admin.',
        'AppManager > Admin > W3appsController > destroy' => 'Delete a W3App from the catalog.',
        'AppManager > Admin > ModulesController > index' => 'View the list of modules only.',
        'AppManager > Admin > ThemesController > index' => 'View the list of website and admin themes.',
        'AppManager > Admin > VersionsController > index' => 'View versions management for W3Apps.',
        'AppManager > Admin > VersionsController > create' => 'Open the add or edit version form.',
        'AppManager > Admin > VersionsController > store' => 'Save a new W3App version.',
        'AppManager > Admin > VersionsController > edit' => 'Open the edit version form.',
        'AppManager > Admin > VersionsController > update' => 'Save changes to a W3App version.',
        'AppManager > Admin > VersionsController > destroy' => 'Delete a W3App version.',
        'AppManager > Admin > AssetsController > index' => 'View the marketplace asset library.',
        'AppManager > Admin > AssetsController > store' => 'Upload a new marketplace asset.',
        'AppManager > Admin > AssetsController > update' => 'Update a marketplace asset.',
        'AppManager > Admin > AssetsController > destroy' => 'Delete a marketplace asset.',
        'AppManager > Admin > CategoriesController > index' => 'Manage the global category tree.',
        'AppManager > Admin > CategoriesController > store' => 'Create a category.',
        'AppManager > Admin > CategoriesController > update' => 'Update a category.',
        'AppManager > Admin > CategoriesController > destroy' => 'Delete a category.',
        'AppManager > Admin > AuthorsController > index' => 'Manage marketplace authors.',
        'AppManager > Admin > AuthorsController > verification' => 'Review author verification requests.',
        'AppManager > Admin > AuthorsController > store' => 'Create a new author profile.',
        'AppManager > Admin > AuthorsController > update' => 'Update an author profile.',
        'AppManager > Admin > AuthorsController > destroy' => 'Delete an author profile.',
        'AppManager > Admin > AuthorsController > updateVerification' => 'Update author verification status.',
        'AppManager > Admin > SubmissionsController > dashboard' => 'View the submissions review dashboard.',
        'AppManager > Admin > SubmissionsController > pending' => 'View pending submissions queue.',
        'AppManager > Admin > SubmissionsController > history' => 'View submission review history.',
        'AppManager > Admin > SubmissionsController > view' => 'View a single submission review detail.',
        'AppManager > Admin > SubmissionsController > update' => 'Submit a review decision on a submission.',
        'AppManager > Admin > ReviewsController > index' => 'Moderate customer ratings and reviews.',
        'AppManager > Admin > ReviewsController > update' => 'Update moderation status of a review.',
        'AppManager > Admin > ReviewsController > destroy' => 'Delete a customer review.',
        'AppManager > Admin > DownloadsController > analytics' => 'View download analytics.',
        'AppManager > Admin > DownloadsController > history' => 'View download history.',
        'AppManager > Admin > DownloadsController > installations' => 'Monitor W3App installations.',
        'AppManager > Admin > ThemePresetsController > index' => 'Manage theme presets.',
        'AppManager > Admin > ThemePresetsController > store' => 'Save a new theme preset.',
        'AppManager > Admin > ThemePresetsController > update' => 'Update a theme preset.',
        'AppManager > Admin > ThemePresetsController > destroy' => 'Delete a theme preset.',
    ],
];