<?php

namespace LaveroAdmin\Admin\Menus\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Controllers\HasResourceActions;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Layout\Column;
use LaveroAdmin\Admin\Layout\Content;
use LaveroAdmin\Admin\Layout\Row;
use LaveroAdmin\Admin\Menus\Models\SiteMenu;
use LaveroAdmin\Admin\Menus\Models\SiteMenuItem;
use LaveroAdmin\Admin\Tree;
use LaveroAdmin\Admin\Widgets\Box;
use LaveroAdmin\Admin\Widgets\Form as WidgetForm;

class MenuItemController
{
    use HasResourceActions;

    public function index(Content $content): Content
    {
        $menus = SiteMenu::withCount('items')->orderBy('id')->get();

        if ($menus->isEmpty()) {
            return $content
                ->header(trans('lavero-admin-menus::menus.items'))
                ->description(trans('admin.list'))
                ->body(view('lavero-admin-menus::no-menus')->render());
        }

        $requestedId = (int) (request('menu_id') ?: session('lavero_menus_active_id', 0));
        $activeMenu = $menus->firstWhere('id', $requestedId) ?: $menus->first();
        session(['lavero_menus_active_id' => $activeMenu->id]);

        return $content
            ->header(trans('lavero-admin-menus::menus.items') . ' — ' . $activeMenu->name)
            ->description(trans('lavero-admin-menus::menus.slug') . ': ' . $activeMenu->slug)
            ->row(view('lavero-admin-menus::menu-switcher', compact('menus', 'activeMenu'))->render())
            ->row(function (Row $row) use ($activeMenu) {
                $row->column(7, $this->treeView($activeMenu)->render());

                $row->column(5, function (Column $column) use ($activeMenu) {
                    $form = new WidgetForm();
                    $form->action(admin_url('site-menus/items'));

                    $form->hidden('menu_id')->default($activeMenu->id);
                    $form->select('parent_id', trans('admin.parent_id'))->options(
                        SiteMenuItem::selectOptions(fn ($q) => $q->where('menu_id', $activeMenu->id))
                    );
                    $form->text('title', trans('admin.title'))->rules('required');
                    $form->text('url', 'URL')->placeholder('/about')->rules([
            'nullable',
            'string',
            'max:2048',
            function ($attribute, $value, $fail) {
                $trimmed = ltrim((string) $value);
                if ($trimmed === '') {
                    return;
                }
                if (preg_match('/\A(?:javascript|data|vbscript)\s*:/i', $trimmed)) {
                    $fail('The URL scheme is not allowed.');
                }
            },
        ]);
                    $form->select('target', trans('lavero-admin-menus::menus.target'))->options([
                        '_self'  => '_self',
                        '_blank' => '_blank',
                    ])->default('_self');
                    $form->icon('icon', trans('admin.icon'))->default('fa-link');
                    $form->text('css_class', 'CSS Class');
                    $form->switch('is_active', trans('lavero-admin-menus::menus.is_active'))->default(1);
                    $form->hidden('_token')->default(csrf_token());

                    $column->append((new Box(trans('lavero-admin-menus::menus.new_item'), $form))->style('success'));
                });
            });
    }

    public function store()
    {
        if (request()->has('_order')) {
            $order = json_decode((string) request()->input('_order'), true);
            $menuId = (int) (request('menu_id') ?: session('lavero_menus_active_id', 0));

            if (is_array($order) && !empty($order)) {
                SiteMenuItem::saveOrder($order);
                if ($menu = SiteMenu::find($menuId)) {
                    SiteMenu::flushCacheForSlug($menu->slug);
                }
            }

            admin_toastr(trans('admin.save_succeeded'));

            return redirect($this->itemsUrl($menuId));
        }

        return $this->getForm()->store();
    }

    public function create(Content $content): Content
    {
        $menuId = $this->resolveMenuId();

        return $content
            ->header(trans('lavero-admin-menus::menus.items'))
            ->description(trans('admin.create'))
            ->body($this->form($menuId));
    }

    public function edit($id, Content $content): Content
    {
        $item = SiteMenuItem::findOrFail($id);
        session(['lavero_menus_active_id' => $item->menu_id]);

        return $content
            ->header(trans('lavero-admin-menus::menus.items'))
            ->description(trans('admin.edit'))
            ->body($this->form($item->menu_id, (int) $id)->edit($id));
    }

    public function parents(Request $request): JsonResponse
    {
        $menuId = (int) $request->input('menu_id', 0);
        $excludeId = (int) $request->input('exclude_id', 0);

        $options = SiteMenuItem::selectOptions(function ($query) use ($menuId, $excludeId) {
            if ($menuId > 0) {
                $query->where('menu_id', $menuId);
            }
            if ($excludeId > 0) {
                $query->where('id', '!=', $excludeId);
            }

            return $query;
        });

        $formatted = [];
        foreach ($options as $id => $text) {
            $formatted[] = [
                'id'   => (string) $id,
                'text' => html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8'),
            ];
        }

        return response()->json($formatted);
    }

    protected function treeView(SiteMenu $menu): Tree
    {
        $tree = new Tree(new SiteMenuItem());
        $tree->disableCreate();
        $tree->query(fn ($model) => $model->where('menu_id', $menu->id));

        $tree->branch(function ($branch) {
            $icon = !empty($branch['icon']) ? '<i class="' . e($branch['icon']) . '"></i> ' : '';
            $title = e($branch['title'] ?? '');
            $url = !empty($branch['url'])
                ? ' <a href="' . e($branch['url']) . '" class="dd-nodrag small text-muted">' . e($branch['url']) . '</a>'
                : '';
            $target = ($branch['target'] ?? '_self') === '_blank'
                ? ' <span class="badge bg-light text-dark border ms-1">_blank</span>'
                : '';
            $badge = empty($branch['is_active'])
                ? ' <span class="badge bg-secondary ms-1">off</span>'
                : '';

            return "{$icon}<strong>{$title}</strong>{$url}{$target}{$badge}";
        });

        return $tree;
    }

    public function form(?int $menuId = null, ?int $excludeId = null): Form
    {
        $resolvedMenuId = $menuId ?: $this->resolveMenuId();
        $form = new Form(new SiteMenuItem());

        $menus = SiteMenu::orderBy('id')->pluck('name', 'id');

        $form->select('menu_id', trans('lavero-admin-menus::menus.menu'))
            ->options($menus)
            ->default($resolvedMenuId)
            ->rules('required');

        $form->select('parent_id', trans('admin.parent_id'))->options(
            SiteMenuItem::selectOptions($resolvedMenuId ? function ($q) use ($resolvedMenuId, $excludeId) {
                $q->where('menu_id', $resolvedMenuId);
                if ($excludeId !== null && $excludeId > 0) {
                    $q->where('id', '!=', $excludeId);
                }

                return $q;
            } : null)
        )->default(0);

        $form->text('title', trans('admin.title'))->rules('required');
        $form->text('url', 'URL')->placeholder('/about')->rules([
            'nullable',
            'string',
            'max:2048',
            function ($attribute, $value, $fail) {
                $trimmed = ltrim((string) $value);
                if ($trimmed === '') {
                    return;
                }
                if (preg_match('/\A(?:javascript|data|vbscript)\s*:/i', $trimmed)) {
                    $fail('The URL scheme is not allowed.');
                }
            },
        ]);
        $form->select('target', trans('lavero-admin-menus::menus.target'))->options([
            '_self'  => '_self',
            '_blank' => '_blank',
        ])->default('_self');
        $form->icon('icon', trans('admin.icon'))->default('fa-link');
        $form->text('css_class', 'CSS Class');
        $form->switch('is_active', trans('lavero-admin-menus::menus.is_active'))->default(1);

        $form->saving(function (Form $form) {
            $targetMenuId = (int) ($form->menu_id ?: $form->model()->menu_id);
            $parentId = (int) $form->parent_id;

            if ($parentId > 0) {
                $validParent = SiteMenuItem::where('id', $parentId)
                    ->where('menu_id', $targetMenuId)
                    ->exists();

                if (!$validParent || $parentId === (int) $form->model()->id) {
                    $form->parent_id = 0;
                }
            }
        });

        $form->saved(function (Form $form) {
            $savedMenuId = (int) $form->model()->menu_id;
            session(['lavero_menus_active_id' => $savedMenuId]);

            $afterSave = request('after-save');
            if ($afterSave === 'continue_editing' || $afterSave === 'continue_creating') {
                return;
            }

            if (request()->ajax() && !request()->pjax()) {
                return;
            }

            admin_toastr(trans('admin.save_succeeded'));

            return redirect($this->itemsUrl($savedMenuId));
        });

        $parentsUrl = route('site-menus.items.parents');
        $excludeParam = $excludeId ? '&exclude_id=' . $excludeId : '';
        Admin::script(<<<JS
(function() {
    var menuSelect = document.querySelector('select[name="menu_id"]');
    var parentSelect = document.querySelector('select[name="parent_id"]');
    if (!menuSelect || !parentSelect) return;

    menuSelect.addEventListener('change', function() {
        var menuId = this.value;
        fetch('{$parentsUrl}?menu_id=' + encodeURIComponent(menuId) + '{$excludeParam}', {
            headers: { 'Accept': 'application/json' }
        })
        .then(function(r) { return r.json(); })
        .then(function(options) {
            parentSelect.innerHTML = '';
            options.forEach(function(opt) {
                var o = document.createElement('option');
                o.value = opt.id;
                o.textContent = opt.text;
                parentSelect.appendChild(o);
            });
            parentSelect.value = '0';
            parentSelect.dispatchEvent(new Event('change'));
        });
    });
})();
JS);

        return $form;
    }

    protected function resolveMenuId(): ?int
    {
        $id = (int) (request('menu_id') ?: session('lavero_menus_active_id', 0));
        if ($id > 0 && SiteMenu::where('id', $id)->exists()) {
            return $id;
        }

        $firstId = SiteMenu::orderBy('id')->value('id');

        return $firstId ? (int) $firstId : null;
    }

    protected function itemsUrl(?int $menuId = null): string
    {
        $base = admin_url('site-menus/items');

        return $menuId ? $base . '?menu_id=' . $menuId : $base;
    }
}
