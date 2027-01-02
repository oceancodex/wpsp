@section('title')
    {{ wpsp_trans('Users', null, true) }}
@endsection

@section('after-title')
    <a href="?page={{$menuSlug}}&tab=users&doaction=create" class="page-title-action button-secondary align-baseline">{{ wpsp_trans('Add new', null, true) }}</a>
@endsection

@section('content')
    @if($current_request->get('doaction') == 'show')
        <div id="poststuff">
            <div class="actions mt-2 mb-3">
                <a class="button" href="?page={{$menuSlug}}&tab=users">Back</a>
            </div>
            <div  class="row gx-3">
                <div class="col">
                    <div class="meta-box-sortables ui-sortable">
                        <div class="postbox">

                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle">{{ wpsp_trans('messages.information') }}</h2>
                                <div class="handle-actions">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="toggle-indicator"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="inside">
                                <table>
                                    <tbody>
                                    <tr>
                                        <td>
                                            @php
                                                if (isset($selected_user)) {
													echo '<pre>'; print_r($selected_user?->toArray()); echo '</pre>';
                                                }
                                            @endphp
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="meta-box-sortables ui-sortable">
                        <div class="postbox">

                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle">{{ wpsp_trans('messages.roles') }}</h2>
                                <div class="handle-actions">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="toggle-indicator"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="inside">
                                <table>
                                    <tbody>
                                    <tr>
                                        <td>
                                            @php
                                                if (isset($selected_user)) {
                                                    echo '<pre>'; print_r($selected_user->roles?->pluck('name')->toArray()); echo '</pre>';
                                                }
                                            @endphp
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                    <div class="meta-box-sortables ui-sortable">
                        <div class="postbox">

                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle">{{ wpsp_trans('messages.permissions') }}</h2>
                                <div class="handle-actions">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="toggle-indicator"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="inside">
                                <table>
                                    <tbody>
                                    <tr>
                                        <td>
                                            @php
                                                $permissions = [];
                                                try {
                                                    $rolesWithPermissions = $selected_user ? $selected_user->roles()->with('permissions')->get() : [];

                                                    foreach ($rolesWithPermissions as $role) {
                                                        $permissions[$role->name] = $role->permissions?->pluck('name')->toArray();
                                                    }
                                                }
                                                catch (\Throwable $e) {}
                                                echo '<pre>'; print_r($permissions); echo '</pre>';
                                            @endphp
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>

    @elseif($current_request->get('doaction') == 'create')
        <form method="POST">
            <input name="action" value="create_user" type="hidden"/>
            @php wp_nonce_field('wpsp_create_user'); @endphp
            <div id="poststuff" class="row gx-3">
                <div class="col">
                    <div class="meta-box-sortables ui-sortable">
                        <div class="postbox">

                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle">{{ wpsp_trans('Add new user', null, true) }}</h2>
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
                                        <input type="text" id="name" name="name" class="w-100 mt-1" value="{{ old('name', 'name_' . time()) }}"/>
                                    </label>
									@error('name')
									<div class="mt-1 text-danger">{{ $message }}</div>
									@enderror
                                </div>

                                <div class="input-group mt-2 mb-3">
                                    <label for="email">
                                        {{ wpsp_trans('Email', null, true) }}:
                                        <input type="text" id="email" name="email" class="w-100 mt-1" value="{{ old('email', 'email_' . time() . '@example.com') }}"/>
                                    </label>
									@error('email')
									<div class="mt-1 text-danger">{{ $message }}</div>
									@enderror
                                </div>

                                <div class="input-group mt-2">
                                    <label for="password">
                                        {{ wpsp_trans('Password', null, true) }}:
                                        <input type="text" id="password" name="password" class="w-100 mt-1" value="{{ wp_unslash($_POST['password'] ?? '123456') }}"/>
                                    </label>
									@error('password')
									<div class="mt-1 text-danger">{{ $message }}</div>
									@enderror
                                </div>

                            </div>

                        </div>
                        <button type="submit" class="button button-primary">{{ wpsp_trans('Add new', null, true) }}</button>
                    </div>
                </div>
            </div>
        </form>

    @elseif($current_request->get('doaction') == 'edit')
        <form method="POST">
            <input name="action" value="update_user" type="hidden"/>
            @php wp_nonce_field('wpsp_update_user'); @endphp
            <div id="poststuff" class="row gx-3">
                <div class="col">
                    <div class="meta-box-sortables ui-sortable">
                        <div class="postbox">

                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle">{{ wpsp_trans('Edit user', null, true) }}</h2>
                                <div class="handle-actions">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="toggle-indicator"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="inside form-table w-auto">

                                <div class="input-group mt-2 mb-3">
{{--									@php--}}
{{--									echo '<pre style="background: white; z-index: 9999; position: relative;">'; print_r(wpsp_app('session.store')->all()); echo '</pre>';--}}
{{--										dump(old('email'));--}}
{{--									@endphp--}}
                                    <label for="name">
                                        {{ wpsp_trans('Name', null, true) }}:
                                        <input type="text" id="name" name="name" class="w-100 mt-1" value="{{ old('name', $selected_user->name ?? '') }}"/>
                                    </label>
									@error('name')
									<div class="mt-1 text-danger">{{ $message }}</div>
									@enderror
                                </div>

                                <div class="input-group mt-2">
									<label for="email">
                                        {{ wpsp_trans('Email', null, true) }}:
                                        <input type="text" id="email" name="email" class="w-100 mt-1" value="{{ old('email', $selected_user->email ?? '') }}"/>
                                    </label>
									@error('email')
									<div class="mt-1 text-danger">{{ $message }}</div>
									@enderror
                                </div>

                            </div>

                        </div>
                        <button type="submit" class="button button-primary">{{ wpsp_trans('Update', null, true) }}</button>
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
                $table?->bulk_edit_form();
				$table?->display();
            @endphp
        </form>
    @endif
@endsection