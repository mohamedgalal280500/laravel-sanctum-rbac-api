<?php

namespace App\Enums;

/**
 * The roles a new installation starts with. Only "admin" is fixed;
 * the others can be changed or removed through the API.
 */
enum DefaultRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Author = 'author';
    case Reader = 'reader';

    /**
     * @return array<int, Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Editor => [
                Permission::ArticlesView,
                Permission::ArticlesViewUnpublished,
                Permission::ArticlesCreate,
                Permission::ArticlesUpdateAny,
                Permission::ArticlesDeleteAny,
                Permission::ArticlesPublish,
                Permission::CategoriesManage,
            ],
            self::Author => [
                Permission::ArticlesView,
                Permission::ArticlesCreate,
            ],
            self::Reader => [
                Permission::ArticlesView,
            ],
        };
    }
}
