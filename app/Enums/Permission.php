<?php

namespace App\Enums;

/**
 * Every permission the code checks. Roles are data and can be changed through
 * the API; permissions only change together with the code that uses them.
 */
enum Permission: string
{
    case ArticlesView = 'articles.view';
    case ArticlesViewUnpublished = 'articles.view-unpublished';
    case ArticlesCreate = 'articles.create';
    case ArticlesUpdateAny = 'articles.update-any';
    case ArticlesDeleteAny = 'articles.delete-any';
    case ArticlesPublish = 'articles.publish';
    case CategoriesManage = 'categories.manage';
    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case RolesView = 'roles.view';
    case RolesManage = 'roles.manage';
    case RolesAssign = 'roles.assign';

    public function description(): string
    {
        return match ($this) {
            self::ArticlesView => 'Read published articles and categories',
            self::ArticlesViewUnpublished => 'Read drafts and articles in review by any author',
            self::ArticlesCreate => 'Write articles, and edit or delete your own drafts',
            self::ArticlesUpdateAny => 'Edit any article in any status',
            self::ArticlesDeleteAny => 'Delete any article',
            self::ArticlesPublish => 'Publish, reject and unpublish articles written by others',
            self::CategoriesManage => 'Create, edit and delete categories',
            self::UsersView => 'See the list of users and their roles',
            self::UsersManage => 'Create, edit and deactivate users',
            self::RolesView => 'See roles and permissions',
            self::RolesManage => 'Create, edit and delete roles',
            self::RolesAssign => 'Change which roles a user has',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
