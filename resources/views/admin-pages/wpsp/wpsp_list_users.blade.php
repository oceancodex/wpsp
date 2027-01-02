@extends('admin-pages.layout')

@section('title')
    {{ wpsp_trans('Users', null, true) }}
@endsection

{{--@section('after-title')--}}
{{--    <a href="?page={{$menuSlug}}&tab=users&doaction=create" class="page-title-action button-secondary align-baseline">{{ wpsp_trans('Add new', null, true) }}</a>--}}
{{--@endsection--}}

@section('content')
	<form method="GET">
		<input type="hidden" name="page" value="{{ wp_unslash($_REQUEST['page'] ?? '') }}"/>
		<input type="hidden" name="tab" value="{{ wp_unslash($_REQUEST['tab'] ?? '') }}"/>
		@php
			$table?->prepare_items();
			$table?->views();
			$table?->search_box('Search', 'search_id');
			$table?->bulk_edit();
			$table?->display();
		@endphp
	</form>
@endsection