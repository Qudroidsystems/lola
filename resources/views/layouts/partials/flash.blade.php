@if ($errors->any())
    <div class="cb-banner danger">
        <i class="ri-error-warning-line"></i>
        <div>
            <strong>Please check the form:</strong>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
