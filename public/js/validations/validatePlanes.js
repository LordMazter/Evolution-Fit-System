$(function() {
  const formSelector = 'form[action="/evofit/planes/nuevo"], form[action="/evofit/planes/editar"]';
  const inputSelector = 'form[action="/evofit/planes/nuevo"] [name="nombre_plan"], form[action="/evofit/planes/editar"] [name="nombre_plan"]';
  const requests = new WeakMap();
  const sequences = new WeakMap();
  const timers = new WeakMap();
  const verifiedValues = new WeakMap();
  const validName = /^[\p{L}\p{M}\p{N} ]+$/u;

  function setState($input, state, message) {
    const $form = $input.closest("form");
    const $feedback = $form.find(".js-plan-name-feedback").first();
    const $submit = $form.find('button[type="submit"]').first();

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
    const currentSequence = (sequences.get(input) || 0) + 1;
    sequences.set(input, currentSequence);
    verifiedValues.delete(input);
    if (requests.has(input)) {
      requests.get(input).abort();
      requests.delete(input);
    }
    if (!name) {
      setState($input, "invalid", "El nombre del plan es obligatorio.");
      return;
    }
    if (!validName.test(name)) {
      setState($input, "invalid", "Usa solo letras, números y espacios en el nombre del plan.");
      return;
    }

    setState($input, "pending", "Verificando nombre...");
    const request = $.ajax({
      url: $form.data("verify-url") || "/evofit/planes/verificar-nombre",
      method: "GET",
      dataType: "json",
      data: {
        nombre: name,
        id_plan: $form.find('[name="id_plan"]').val() || ""
      },
      headers: { "X-Requested-With": "XMLHttpRequest" }
    })
      .done(function(result) {
        if (sequences.get(input) !== currentSequence) {
          return;
        }
        if (result.exists === true) {
          setState($input, "invalid", "Ya existe un plan con ese nombre.");
          return;
        }
        verifiedValues.set(input, name);
        setState($input, "valid", "Nombre disponible.");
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

  $(document).on("input", inputSelector, function() {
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

  $(document).on("blur", inputSelector, function() {
    window.clearTimeout(timers.get(this));
    verify($(this));
  });

  $(document).on("submit", formSelector, function(event) {
    const $input = $(this).find('[name="nombre_plan"]').first();
    if (verifiedValues.get($input[0]) !== String($input.val()).trim()) {
      event.preventDefault();
      window.clearTimeout(timers.get($input[0]));
      verify($input);
    }
  });
});