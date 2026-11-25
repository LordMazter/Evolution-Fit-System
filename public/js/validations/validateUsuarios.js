$(function() {
  const formSelector = "form[data-user-cedula-form]";
  const inputSelector = formSelector + ' [name="cedula"]';
  const requests = new WeakMap();
  const sequences = new WeakMap();
  const timers = new WeakMap();
  const verifiedValues = new WeakMap();
  const pendingSubmits = new WeakSet();

  function setState($input, state, message) {
    const $form = $input.closest("form");
    const $feedback = $form.find(".js-user-cedula-feedback").first();
    const $submit = $form.find('button[type="submit"]').first();
    $input.removeClass("is-valid is-invalid");
    $feedback
      .removeClass("valid-feedback invalid-feedback form-text d-block text-muted")
      .text(message || "");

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
    const cedula = String($input.val()).trim();
    const currentSequence = (sequences.get(input) || 0) + 1;
    sequences.set(input, currentSequence);
    verifiedValues.delete(input);
    if (requests.has(input)) {
      requests.get(input).abort();
      requests.delete(input);
    }
    if (!cedula) {
      pendingSubmits.delete($form[0]);
      setState($input, "neutral", "");
      return;
    }
    if (!/^\d+$/.test(cedula)) {
      pendingSubmits.delete($form[0]);
      setState($input, "invalid", "La cédula solo debe contener números.");
      return;
    }

    setState($input, "pending", "Verificando cédula...");
    const request = $.ajax({
      url: $form.data("verify-url") || "/evofit/usuarios/verificar-cedula",
      method: "GET",
      dataType: "json",
      data: {
        cedula: cedula,
        id_usuario: $form.find('[name="id_usuario"]').val() || ""
      },
      headers: { "X-Requested-With": "XMLHttpRequest" }
    })
      .done(function(result) {
        if (currentSequence !== sequences.get(input)) {
          return;
        }
        if (result.registrada === true) {
          pendingSubmits.delete($form[0]);
          setState($input, "invalid", "Esta cédula ya está registrada como usuario.");
          return;
        }
        verifiedValues.set(input, cedula);
        setState($input, "valid", "Cédula disponible.");
        if (pendingSubmits.has($form[0])) {
          pendingSubmits.delete($form[0]);
          $form[0].requestSubmit();
        }
      })
      .fail(function(xhr, status) {
        if (currentSequence === sequences.get(input) && status !== "abort") {
          pendingSubmits.delete($form[0]);
          setState($input, "error", "No se pudo verificar la cédula. Intenta nuevamente.");
        }
      })
      .always(function() {
        if (currentSequence === sequences.get(input)) {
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
    pendingSubmits.delete(input.form);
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

  $(document).on("shown.bs.modal", ".modal", function() {
    const $input = $(this).find(inputSelector).first();
    if ($input.length) {
      verify($input);
    }
  });

  $(document).on("submit", formSelector, function(event) {
    const $input = $(this).find('[name="cedula"]').first();
    if (verifiedValues.get($input[0]) !== String($input.val()).trim()) {
      event.preventDefault();
      window.clearTimeout(timers.get($input[0]));
      pendingSubmits.add(this);
      verify($input);
    }
  });
});