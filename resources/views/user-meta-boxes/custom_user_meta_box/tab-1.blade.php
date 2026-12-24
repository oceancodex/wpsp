@section('content')
    <div class="input-group mt-2">
        <label for="wpsp_phone">
            Phone:
            <input type="text" id="wpsp_phone" name="wpsp_phone" class="w-100 mt-1" value="{{ get_user_meta($user->ID, 'wpsp_phone', true) }}"/>
        </label>
    </div>
@endsection