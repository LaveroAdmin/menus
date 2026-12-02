<div class="card mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-semibold text-muted me-1">{{ trans('lavero-admin-menus::menus.select_menu') }}:</span>
            @foreach($menus as $menu)
                <a href="{{ admin_url('site-menus/items?menu_id=' . $menu->id) }}"
                   class="btn btn-sm {{ $menu->id === $activeMenu->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $menu->name }}
                    <span class="badge {{ $menu->id === $activeMenu->id ? 'bg-light text-dark' : 'bg-secondary' }} ms-1">{{ $menu->items_count }}</span>
                    @if(!$menu->is_active)
                        <span class="badge bg-warning text-dark ms-1">off</span>
                    @endif
                </a>
            @endforeach
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ admin_url('site-menus') }}" class="btn btn-sm btn-outline-secondary">
                <i class="icon-arrow-left me-1"></i> {{ trans('lavero-admin-menus::menus.back_to_menus') }}
            </a>
        </div>
    </div>
</div>

@if((int) $activeMenu->items_count === 0)
    <div class="alert alert-info mb-3">
        {{ trans('lavero-admin-menus::menus.empty_menu_items', ['menu' => $activeMenu->name]) }}
    </div>
@endif
