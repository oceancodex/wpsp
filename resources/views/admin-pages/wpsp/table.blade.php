@section('title')
    {{ wpsp_trans('Table', null, true) }}
@endsection

@section('after-title')
    <a href="?page={{$menuSlug}}&tab=table&doaction=create" class="page-title-action button-secondary align-baseline">{{ wpsp_trans('Add new', null, true) }}</a>
@endsection

@section('content')

    @if ($current_request->get('doaction') == 'create')
        <form method="POST">
            <input name="action" value="create_setting" type="hidden"/>
            @php wp_nonce_field('wpsp_create_setting'); @endphp
            <div id="poststuff" class="row gx-3">
                <div class="col">
                    <div class="meta-box-sortables ui-sortable">
                        <div class="postbox">

                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle">{{ wpsp_trans('Add new setting', null, true) }}</h2>
                                <div class="handle-actions">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="toggle-indicator"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="inside form-table w-auto">

                                <div class="input-group mt-2 mb-3">
                                    <label for="key">
                                        {{ wpsp_trans('Key', null, true) }}:
                                        <input type="text" id="key" name="key" class="w-100 mt-1" value="{{ wp_unslash($_POST['key'] ?? '') }}"/>
                                    </label>
                                </div>

                                <div class="input-group mt-2">
                                    <label for="value">
                                        {{ wpsp_trans('Value', null, true) }}:
                                        <input type="text" id="value" name="value" class="w-100 mt-1" value="{{ wp_unslash($_POST['value'] ?? '') }}"/>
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