@section('title')
    {{ wpsp_trans('Roles', null, true) }}
@endsection

@section('after-title')
    <a href="?page={{$menuSlug}}&tab=roles&doaction=create" class="page-title-action button-secondary align-baseline">{{ wpsp_trans('Add new', null, true) }}</a>
    <a href="{!! wp_nonce_url('?page=' . urlencode($menuSlug) . '&tab=roles&doaction=refresh', 'wpsp_refresh_roles') !!}" class="page-title-action button-primary">{{ wpsp_trans('Refresh all custom roles', null, true) }}</a>
@endsection

@section('content')

    @if ($current_request->get('doaction') == 'create')
        <form method="POST">
            <input name="action" value="create_role" type="hidden"/>
            @php wp_nonce_field('wpsp_create_role'); @endphp
            <div id="poststuff" class="row gx-3">
                <div class="col">
                    <div class="meta-box-sortables ui-sortable">
                        <div class="postbox">

                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle">{{ wpsp_trans('Add new role', null, true) }}</h2>
                                <div class="handle-actions">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="toggle-indicator"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="inside form-table w-auto">

                                <div class="input-group mt-2 mb-3">
                                    <label for="name">
                                        {{ wpsp_trans('Name', null, true) }}:
                                        <input type="text" id="name" name="name" class="w-100 mt-1" value="{{ wp_unslash($_POST['name'] ?? '') }}"/>
                                    </label>
                                </div>

                                <div class="input-group mt-2">
                                    <label for="guard_name">
                                        {{ wpsp_trans('Guard name', null, true) }}:
                                        <input type="text" id="guard_name" name="guard_name" class="w-100 mt-1" value="{{ wp_unslash($_POST['guard_name'] ?? '') }}"/>
                                    </label>
                                </div>

                            </div>

                        </div>
                        <button type="submit" class="button button-primary">{{ wpsp_trans('Add new', null, true) }}</button>
                    </div>
                </div>
            </div>
        </form>
    @else
        <form method="GET">
            <input type="hidden" name="page" value="{{ wp_unslash($_REQUEST['page'] ?? '') }}"/>
            <input type="hidden" name="tab" value="{{ wp_unslash($_REQUEST['tab'] ?? '') }}"/>
            @php
                $table?->prepare_items();
                $table?->views();
                $table?->search_box('Search', 'search_id');
                $table?->display();
            @endphp
        </form>
    @endif
@endsection