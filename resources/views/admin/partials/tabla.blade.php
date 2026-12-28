<script>
    $(function () {
        if (!$.fn.DataTable) return;
        $('#tabla').DataTable({
            pageLength: 25, autoWidth: false, order: [[{{ $orden ?? 0 }}, 'desc']],
            language: {
                emptyTable: 'No hay registros', zeroRecords: 'Sin resultados', search: 'Buscar:',
                info: 'Mostrando _START_ a _END_ de _TOTAL_', infoEmpty: 'Sin registros', infoFiltered: '(de _MAX_)',
                lengthMenu: 'Mostrar _MENU_', paginate: { next: 'Siguiente', previous: 'Anterior' },
            },
        });
    });
</script>
