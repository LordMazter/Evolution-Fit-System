// Usamos $(document).on para asegurar que detecte el input dentro del modal de Bootstrap
$(document).ready(function() {
    $(document).on('input', '#cedula_cliente', function() {
        let cedula = $(this).val().trim();
        let $feedback = $('#cedula-feedback');
        let $btnGuardar = $('#btn-guardar');

        if (cedula.length === 0) {
            $feedback.text('');
            $(this).removeClass('is-invalid is-valid');
            $btnGuardar.prop('disabled', false);
            return;
        }

        // Petición AJAX con jQuery
        $.get('/evofit/clientes/verificar-cedula', { cedula: cedula }, function(data) {
            console.log("Respuesta del servidor:", data); // <-- Mira esto en la consola F12
            if (data.registrada) {
                $feedback.html('<span class="text-danger">⚠️ Esta cédula ya está registrada en el sistema.</span>');
                $('#cedula_cliente').addClass('is-invalid').removeClass('is-valid');
                $btnGuardar.prop('disabled', true);
            } else {
                $feedback.html('<span class="text-success">✔ Cédula disponible.</span>');
                $('#cedula_cliente').addClass('is-valid').removeClass('is-invalid');
                $btnGuardar.prop('disabled', false);
            }
        }).fail(function(jqXHR, textStatus, errorThrown) {
            console.error("Error AJAX:", textStatus, errorThrown);
        });
    });
});