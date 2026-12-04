@if (session('success'))
    <div class="ct-alert ct-alert-success" role="status">{{ session('success') }}</div>
@endif

@if (session('status'))
    <div class="ct-alert ct-alert-info" role="status">{{ session('status') }}</div>
@endif

@if ($errors->any())
    <div class="ct-alert ct-alert-error" role="alert">
        <ul style="margin:0; padding-left:18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
