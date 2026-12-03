{{--
    Tras reportar o retirar (#223): el aviso, junto al contenido (#276). También si con ese
    reporte se ha ocultado, para que quien lo hizo vea que se envió.
--}}
<x-notice :at="$content->reportRouteType().'-'.$content->getKey()" class="font-display text-[0.9375rem] font-semibold text-route" />
