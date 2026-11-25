$(function() {
  const formSelector = 'form[action="/evofit/clientes/crear"], form[action="/evofit/clientes/editar"]';
  const inputSelector = 'form[action="/evofit/clientes/crear"] [name="cedula_cliente"], form[action="/evofit/clientes/editar"] [name="cedula_cliente"], #cedula_cliente';
  const requests = new WeakMap();
  const sequences = new WeakMap();
  const timers = new WeakMap();
  const verifiedValues = new WeakMap();

  function setState($input, state, message) {
    const $form = $input.closest("form");
    const $feedback = $form.find(".js-cedula-feedback").first().add($("#cedula-feedback").filter(function() {
      return this.closest("form") === $form[0];
    }));
    let $submit = $form.find('button[type="submit"]').first();
    if (!$submit.length) {
      $submit = $("#btn-guardar");
    }

    $input.removeClass("is-valid is-invalid");
    $feedback
      .removeClass("valid-feedback invalid-feedback form-text d-block text-muted text-danger text-success")
      .text(message || "");

    if (state === "valid") {
      $input.addClass("is-valid");
      $feedback.addClass("valid-feedback");
      $submit.prop("disabled", false);
    } else if (state === "invalid" || state === "error") {
      $input.addClass("is-invalid");
      $feedback.addClass("invalid-feedback");
      $submit.prop("disabled", true);
    } else if (state === "pending") {
      $feedback.addClass("form-text d-block text-muted");
      $submit.prop("disabled", true);
    } else {
      $submit.prop("disabled", false);
    }
  }

  function verify($input) {
    const input = $input[0];
    const $form = $input.closest("form");
    const cedula = String($input.val()).trim();
    const sequence = (sequences.get(input) || 0) + 1;
    sequences.set(input, sequence);
    verifiedValues.delete(input);

    if (requests.has(input)) {
      requests.get(input).abort();
      requests.delete(input);
    }

    if (!cedula) {
      setState($input, "neutral", "");
      return;
    }
    if (!/^\d+$/.test(cedula)) {
      setState($input, "invalid", "La cédula solo debe contener números.");
      return;
    }

    setState($input, "pending", "Verificando cédula...");
    const request = $.ajax({
      url: $form.data("verify-url") || "/evofit/clientes/verificar-cedula",
      method: "GET",
      dataType: "json",
      data: {
        cedula: cedula,
        id_cliente: $form.find('[name="id_cliente"]').val() || ""
      },
      headers: { "X-Requested-With": "XMLHttpRequest" }
    })
      .done(function(result) {
        if (sequences.get(input) !== sequence) {
          return;
        }
        if (result.registrada === true) {
          setState($input, "invalid", "Esta cédula ya está registrada.");
          return;
        }
        verifiedValues.set(input, cedula);
        setState($input, "valid", "Cédula disponible.");
      })
      .fail(function(xhr, status) {
        if (sequences.get(input) === sequence && status !== "abort") {
          setState($input, "error", "No se pudo verificar la cédula. Intenta nuevamente.");
        }
      })
      .always(function() {
        if (sequences.get(input) === sequence) {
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
    const sequence = (sequences.get(input) || 0) + 1;
    sequences.set(input, sequence);
    verifiedValues.delete(input);
    const cedula = String($(input).val()).trim();
    if (cedula && !/^\d+$/.test(cedula)) {
      verify($(input));
      return;
    }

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
    const $input = $(this).find('[name="cedula_cliente"]').first();
    const cedula = String($input.val()).trim();
    if (verifiedValues.get($input[0]) !== cedula) {
      event.preventDefault();
      window.clearTimeout(timers.get($input[0]));
      verify($input);
    }
  });
});