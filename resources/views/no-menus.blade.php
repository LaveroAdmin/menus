<div class="card">
    <div class="card-body text-center py-5">
        <i class="icon-bars fs-1 text-muted mb-3 d-block"></i>
        <h5>{{ trans('lavero-admin-menus::menus.no_menus') }}</h5>
        <p class="text-muted mb-3">{{ trans('lavero-admin-menus::menus.create_menu_first') }}</p>
        <a href="{{ admin_url('site-menus/create') }}" class="btn btn-primary">
            <i class="icon-plus me-1"></i> {{ trans('lavero-admin-menus::menus.create_menu') }}
        </a>
    </div>
</div>
