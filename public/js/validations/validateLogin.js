$(function() {
  const $form = $("#loginForm");
  if ($form.length === 0) {
    return;
  }
  const $id = $("#id");
  const $password = $("#password");
  const $submit = $form.find('button[type="submit"]');
  const $idFeedback = $("#idFeedback");
  const $passwordFeedback = $("#passwordFeedback");
  const $alert = $("#loginAlert");
  const verifyUrl = $form.data("verify-url");
  let userVerified = false;
  let verificationRequest = null;
  let verificationTimer = null;
  let verificationSequence = 0;

  function setFieldState($input, $feedback, state, message) {
    $input.removeClass("is-valid is-invalid");
    $feedback
      .removeClass("valid-feedback invalid-feedback form-text d-block text-muted")
      .text(message || "");

    if (state === "valid") {
      $input.addClass("is-valid");
      $feedback.addClass("valid-feedback");
    } else if (state === "invalid") {
      $input.addClass("is-invalid");
      $feedback.addClass("invalid-feedback");
    } else if (state === "pending") {
      $feedback.addClass("form-text d-block text-muted");
    } else {
      $feedback.addClass("invalid-feedback");
    }
  }

  function updateSubmitState() {
    $submit.prop("disabled", !userVerified || $password.val().length === 0);
  }

  function verifyUser() {
    const id = String($id.val()).trim();
    const currentSequence = ++verificationSequence;
    userVerified = false;

    if (verificationRequest) {
      verificationRequest.abort();
      verificationRequest = null;
    }

    if (id.length === 0) {
      setFieldState($id, $idFeedback, "neutral", "");
      updateSubmitState();
      return;
    }

    if (!/^\d+$/.test(id)) {
      setFieldState($id, $idFeedback, "invalid", "La cédula solo debe contener números.");
      updateSubmitState();
      return;
    }

    setFieldState($id, $idFeedback, "pending", "Verificando cédula...");
    updateSubmitState();

    verificationRequest = $.ajax({
      url: verifyUrl,
      method: "GET",
      data: { id: id },
      dataType: "json",
      headers: { "X-Requested-With": "XMLHttpRequest" }
    })
      .done(function(result) {
        if (currentSequence !== verificationSequence) {
          return;
        }

        userVerified = result.status === "ok" && result.data?.exists === true;
        setFieldState(
          $id,
          $idFeedback,
          userVerified ? "valid" : "invalid",
          result.msg || (userVerified
            ? "Usuario encontrado."
            : "No se encontró un usuario activo con esa cédula.")
        );
        updateSubmitState();
      })
      .fail(function(xhr, status) {
        if (currentSequence !== verificationSequence || status === "abort") {
          return;
        }

        userVerified = false;
        setFieldState($id, $idFeedback, "invalid", "No se pudo verificar la cédula. Intenta nuevamente.");
        updateSubmitState();
      })
      .always(function() {
        if (currentSequence === verificationSequence) {
          verificationRequest = null;
        }
      });
  }

  function showAlert(message, type) {
    $alert
      .removeClass("d-none alert-danger alert-success alert-warning")
      .addClass("alert-" + type)
      .text(message);
  }

  function hideAlert() {
    $alert.addClass("d-none").text("");
  }

  $submit.prop("disabled", true);

  $id.on("input", function() {
    window.clearTimeout(verificationTimer);
    verificationSequence++;
    userVerified = false;
    setFieldState($id, $idFeedback, "neutral", "");
    updateSubmitState();
    verificationTimer = window.setTimeout(verifyUser, 350);
  });

  $id.on("blur", function() {
    window.clearTimeout(verificationTimer);
    verifyUser();
  });

  $password.on("input", function() {
    if ($password.val().length > 0) {
      setFieldState($password, $passwordFeedback, "neutral", "");
    }
    hideAlert();
    updateSubmitState();
  });

  $password.on("blur", function() {
    if ($password.val().length === 0) {
      setFieldState($password, $passwordFeedback, "invalid", "Introduce tu contraseña.");
    }
  });

  $form.on("submit", function(event) {
    event.preventDefault();
    hideAlert();

    if (!userVerified) {
      if ($id.val()) {
        window.clearTimeout(verificationTimer);
        verifyUser();
      }
      showAlert("Verifica una cédula registrada antes de iniciar sesión.", "warning");
      return;
    }

    if ($password.val().length === 0) {
      setFieldState($password, $passwordFeedback, "invalid", "Introduce tu contraseña.");
      $password.trigger("focus");
      return;
    }

    const originalButtonText = $submit.text();
    $submit.prop("disabled", true).text("Ingresando...");
    $id.prop("disabled", true);
    $password.prop("disabled", true);

    $.ajax({
      url: $form.attr("action"),
      method: "POST",
      contentType: "application/json",
      dataType: "json",
      data: JSON.stringify({
        id: String($id.val()).trim(),
        password: $password.val()
      }),
      headers: { "X-Requested-With": "XMLHttpRequest" }
    })
      .done(function(result) {
        if (result.status !== "ok" || !result.redirect) {
          showAlert(result.msg || "No se pudo iniciar sesión.", "danger");
          return;
        }

        setFieldState($password, $passwordFeedback, "valid", "");
        showAlert("Inicio de sesión exitoso. Redirigiendo...", "success");
        window.location.assign(result.redirect);
      })
      .fail(function(xhr) {
        const result = xhr.responseJSON || {};
        const message = result.msg || "Error al conectar con el servidor.";

        if (xhr.status === 401) {
          setFieldState($password, $passwordFeedback, "invalid", message);
        }
        showAlert(message, "danger");
      })
      .always(function() {
        $id.prop("disabled", false);
        $password.prop("disabled", false);
        $submit.text(originalButtonText);
        updateSubmitState();
      });
  });
});
