@section('title')
    {{ wpsp_trans('messages.settings') }}
@endsection

@section('content')
	@dump(session()->all())
    <form method="POST" autocomplete="off">
        <input name="action" value="save_settings" type="hidden"/>
        @php wp_nonce_field('wpsp_save_settings'); @endphp
        @include('admin-pages.poststuff')
    </form>
@endsection

@push('scripts')
	<script src="{{ wpsp_asset('widen/plugins/autonumeric/autoNumeric.min.js') }}"></script>
	<script src="{{ wpsp_asset('widen/plugins/jquery-repeater/jquery.repeater.min.js') }}"></script>
@endpush