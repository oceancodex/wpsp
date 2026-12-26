<label for="_customize-input-{{ $control->id }}" class="customize-control-title">
	{{ $control->label }} (Blade)
</label>

<span class="description customize-control-description">
    {{ $control->description }}
</span>

<input id="_customize-input-{{ $control->id }}" type="text" {!! $control->link() !!} value="{{ $control->value() }}"/>