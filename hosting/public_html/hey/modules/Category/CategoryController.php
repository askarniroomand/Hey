<?php
declare(strict_types=1);

namespace Hey\Modules\Category;

use Hey\Core\Database;
use Hey\Core\Request;
use Hey\Core\Response;
use Hey\Core\Validator;
use function Hey\Core\now_utc;

final class CategoryController
{
    public function index(Request $request): void
    {
        $userId = (int) $request->userId();
        $items = Database::fetchAll(
            'SELECT * FROM categories WHERE (user_id IS NULL OR user_id = ?) AND deleted_at IS NULL ORDER BY sort_order, id',
            [$userId]
        );
        Response::success($items);
    }

    public function store(Request $request): void
    {
        $userId = (int) $request->userId();
        $v = Validator::make($request->all())->validate([
            'name' => 'required|min:1|max:80',
            'color' => 'max:20',
            'icon' => 'max:50',
        ]);
        $v->abortIfFailed();
        $id = Database::insert('categories', [
            'user_id' => $userId,
            'name' => $request->input('name'),
            'color' => $request->input('color') ?? '#7C4DFF',
            'icon' => $request->input('icon') ?? 'category',
            'is_default' => 0,
            'sort_order' => (int) ($request->input('sort_order') ?? 100),
            'created_at' => now_utc(),
            'updated_at' => now_utc(),
        ]);
        Response::success(Database::fetch('SELECT * FROM categories WHERE id=?', [$id]), 'دسته ایجاد شد', 201);
    }

    public function update(Request $request): void
    {
        $userId = (int) $request->userId();
        $id = (int) $request->getAttribute('id');
        $row = Database::fetch(
            'SELECT * FROM categories WHERE id=? AND user_id=? AND deleted_at IS NULL',
            [$id, $userId]
        );
        if (!$row) {
            Response::error('دسته یافت نشد یا سیستمی است', 404);
        }
        $update = ['updated_at' => now_utc()];
        foreach (['name', 'color', 'icon', 'sort_order'] as $f) {
            if ($request->input($f) !== null) {
                $update[$f] = $request->input($f);
            }
        }
        Database::update('categories', $update, 'id = :id', ['id' => $id]);
        Response::success(Database::fetch('SELECT * FROM categories WHERE id=?', [$id]), 'دسته به‌روز شد');
    }

    public function destroy(Request $request): void
    {
        $userId = (int) $request->userId();
        $id = (int) $request->getAttribute('id');
        $n = Database::update('categories', [
            'deleted_at' => now_utc(),
        ], 'id = :id AND user_id = :uid', ['id' => $id, 'uid' => $userId]);
        if (!$n) {
            Response::error('دسته یافت نشد', 404);
        }
        Response::success(null, 'دسته حذف شد');
    }
}
