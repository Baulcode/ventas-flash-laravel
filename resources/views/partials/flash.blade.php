@foreach (['success' => 'success', 'error' => 'danger'] as $clave => $color)
    @if (session($clave))
        <div class="alert alert-{{ $color }} alert-dismissible fade show">
            {{ session($clave) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
@endforeach
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
