{{--
    Tras reportar o retirar (#223): el aviso, junto al contenido. También si con ese
    reporte se ha ocultado, para que quien lo hizo vea que se envió.
--}}
@php
    use App\Http\Controllers\ReportController;

    [$status, $flashedAnchor] = session('report', [null, null]);
@endphp

@if ($flashedAnchor === $content->reportRouteType().'-'.$content->getKey())
    <p role="status" class="font-display text-[0.9375rem] font-semibold text-route">
        ✓ {{ $status === ReportController::SENT ? __('Thanks: a moderator will review it if more people report it.') : __('Report withdrawn.') }}
    </p>
@endif
