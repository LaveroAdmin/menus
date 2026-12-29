<div class="la-toolbar">
    <div class="la-toolbar-group">
        <span class="small fw-semibold text-muted me-1">{{ trans('lavero-admin-menus::menus.select_menu') }}:</span>
        <div class="la-segmented" role="group">
            @foreach($menus as $menu)
                <a href="{{ admin_url('site-menus/items?menu_id=' . $menu->id) }}"
                   class="la-segmented__item {{ $menu->id === $activeMenu->id ? 'is-active' : '' }}">
                    {{ $menu->name }}
                    <span class="la-badge la-badge--neutral la-tabular" style="padding:1px 5px;font-size:0.68rem;">{{ $menu->items_count }}</span>
                    @if(!$menu->is_active)
                        <span class="la-badge la-badge--warning" style="padding:1px 5px;font-size:0.68rem;">off</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
    <div class="la-toolbar-group">
        <a href="{{ admin_url('site-menus') }}" class="btn btn-sm btn-outline-secondary">
            <i class="icon-arrow-left me-1"></i> {{ trans('lavero-admin-menus::menus.back_to_menus') }}
        </a>
    </div>
</div>

@if((int) $activeMenu->items_count === 0)
    <div class="alert alert-info mb-3">
        {{ trans('lavero-admin-menus::menus.empty_menu_items', ['menu' => $activeMenu->name]) }}
    </div>
@endif
