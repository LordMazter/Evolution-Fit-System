$(function() {
  const formSelector = 'form[action="/evofit/entrenadores/rutina/crear"]';
  const requests = new WeakMap();
  const sequences = new WeakMap();
  const timers = new WeakMap();
  const verifiedValues = new WeakMap();

  function setState($input, state, message) {
    const $form = $input.closest("form");
    const $feedback = $form.find(".js-routine-name-feedback");
    const $submit = $form.find('button[type="submit"]');
    $input.removeClass("is-valid is-invalid");
    $feedback.removeClass("valid-feedback invalid-feedback form-text d-block text-muted").text(message || "");

    if (state === "valid") {
      $input.addClass("is-valid");
      $feedback.addClass("valid-feedback");
      $submit.prop("disabled", false);
    } else if (state === "pending") {
      $feedback.addClass("form-text d-block text-muted");
      $submit.prop("disabled", true);
    } else if (state === "invalid" || state === "error") {
      $input.addClass("is-invalid");
      $feedback.addClass("invalid-feedback");
      $submit.prop("disabled", true);
    } else {
      $submit.prop("disabled", false);
    }
  }

  function verify($input) {
    const input = $input[0];
    const $form = $input.closest("form");
    const name = String($input.val()).trim();
    const clientId = $form.find('[name="id_cliente"]').val();
    const currentSequence = (sequences.get(input) || 0) + 1;
    sequences.set(input, currentSequence);
    verifiedValues.delete(input);

    if (requests.has(input)) {
      requests.get(input).abort();
      requests.delete(input);
    }
    if (!name) {
      setState($input, "invalid", "El nombre de la rutina es obligatorio.");
      return;
    }
    if (name.length > 100) {
      setState($input, "invalid", "El nombre no puede superar 100 caracteres.");
      return;
    }

    setState($input, "pending", "Verificando nombre...");
    const request = $.ajax({
      url: $form.data("verify-url") || "/evofit/entrenadores/rutina/verificar-nombre",
      method: "GET",
      dataType: "json",
      data: { id_cliente: clientId, nombre: name },
      headers: { "X-Requested-With": "XMLHttpRequest" }
    })
      .done(function(result) {
        if (sequences.get(input) !== currentSequence) {
          return;
        }
        if (result.exists === true) {
          setState($input, "invalid", "Ese cliente ya tiene una rutina activa con ese nombre.");
          return;
        }
        verifiedValues.set(input, name);
        setState($input, "valid", "Nombre disponible para este cliente.");
      })
      .fail(function(xhr, status) {
        if (sequences.get(input) === currentSequence && status !== "abort") {
          setState($input, "error", "No se pudo verificar el nombre. Intenta nuevamente.");
        }
      })
      .always(function() {
        if (sequences.get(input) === currentSequence) {
          requests.delete(input);
        }
      });
    requests.set(input, request);
  }

  $(document).on("input", formSelector + ' [name="nombre_rutina"]', function() {
    const input = this;
    window.clearTimeout(timers.get(input));
    if (requests.has(input)) {
      requests.get(input).abort();
      requests.delete(input);
    }
    sequences.set(input, (sequences.get(input) || 0) + 1);
    verifiedValues.delete(input);
    setState($(input), "neutral", "");
    timers.set(input, window.setTimeout(function() {
      verify($(input));
    }, 350));
  });

  $(document).on("blur", formSelector + ' [name="nombre_rutina"]', function() {
    window.clearTimeout(timers.get(this));
    verify($(this));
  });

  $(document).on("submit", formSelector, function(event) {
    const $input = $(this).find('[name="nombre_rutina"]').first();
    if (verifiedValues.get($input[0]) !== String($input.val()).trim()) {
      event.preventDefault();
      window.clearTimeout(timers.get($input[0]));
      verify($input);
    }
  });
});
