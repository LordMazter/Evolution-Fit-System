(() => {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.DataTable !== 'function') {
      console.error('DataTables no está disponible para inicializar las tablas configuradas.');
      return;
    }

    document.querySelectorAll('table[data-datatable]').forEach((table) => {
      const actionColumn = Number(table.dataset.dtActionsColumn);
      const columnDefs = Number.isInteger(actionColumn)
        ? [{ targets: actionColumn, className: 'all', orderable: false, searchable: false }]
        : [];

      new window.DataTable(table, {
        responsive: true,
        pageLength: 10,
        order: [],
        language: {
          emptyTable: table.dataset.dtEmptyMessage || 'No hay registros disponibles.',
          info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
          infoEmpty: 'Mostrando 0 a 0 de 0 registros',
          infoFiltered: '(filtrado de _MAX_ registros)',
          lengthMenu: 'Mostrar _MENU_ registros',
          search: 'Buscar:',
          searchPlaceholder: 'Buscar...',
          zeroRecords: 'No se encontraron resultados',
          paginate: {
            first: 'Primero',
            last: 'Último',
            next: 'Siguiente',
            previous: 'Anterior'
          }
        },
        columnDefs
      });
    });
  });
})();
