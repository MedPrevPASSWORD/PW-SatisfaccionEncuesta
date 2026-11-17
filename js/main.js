document.addEventListener("DOMContentLoaded", () => {
  document.getElementById("success-alert").style.display = "none";
});

const form = document.getElementById("miForm");
const spansAreas = [
  document.getElementById("Nutricion"),
  document.getElementById("medicina"),
  document.getElementById("fisica"),
  document.getElementById("satisfecho"),
  document.getElementById("normal"),
  document.getElementById("insatisfecho")
];

let submissionInProgress = false;

form.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (submissionInProgress) return;

  const area = document.querySelector('input[name="p1-area_atencion"]:checked');
  const experiencia = document.querySelector('input[name="p2-experiencia"]:checked');
  const puntualidad = document.querySelector('input[name="p3-puntualidad"]:checked');
  const recomendacion = document.querySelector('input[name="p4-recomendacion"]:checked');
  const entrenador = document.querySelector('input[name="p5-entrenador"]:checked');
  const plataforma = document.querySelector('input[name="p6-plataforma"]:checked');

  if (!area || !experiencia || !puntualidad || !recomendacion || !entrenador || !plataforma) {
    showFailedAlert("Por favor responde todas las preguntas obligatorias.");
    return;
  }

  const datos = {
    area_atencion: area.value,
    experiencia: experiencia.value,
    puntualidad: puntualidad.value,
    recomendacion: recomendacion.value,
    entrenador: entrenador.value,
    plataforma: plataforma.value,
    comentarios: document.getElementById("comentario").value.trim()
  };

  const submitButton = document.getElementById("btnFinalizar");
  const originalButtonText = submitButton.textContent;
  submissionInProgress = true;
  submitButton.disabled = true;
  submitButton.textContent = "Enviando...";
  submitButton.setAttribute("aria-busy", "true");

  try {
    const response = await fetch("php/send_response.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(datos)
    });
    const result = await response.json();

    if (!response.ok || !result.success) {
      showFailedAlert(result.message || "No fue posible enviar la encuesta.");
      return;
    }

    form.reset();
    showSuccessAlert();
  } catch (error) {
    console.error("Error al enviar la encuesta:", error);
    showFailedAlert("No fue posible conectar con el servidor. Inténtalo nuevamente.");
  } finally {
    submissionInProgress = false;
    submitButton.disabled = false;
    submitButton.textContent = originalButtonText;
    submitButton.removeAttribute("aria-busy");
  }
});

function toggleDisplay(showId, hideIds) {
  const shownElement = document.getElementById(showId);
  shownElement.style.display = "flex";
  shownElement.style.fontSize = "20px";
  hideIds.forEach((id) => {
    document.getElementById(id).style.display = "none";
  });
}

document.getElementById("satisfecho-icon").addEventListener("click", () => {
  toggleDisplay("satisfecho", ["normal", "insatisfecho"]);
});

document.getElementById("normal-icon").addEventListener("click", () => {
  toggleDisplay("normal", ["satisfecho", "insatisfecho"]);
});

document.getElementById("insatisfecho-icon").addEventListener("click", () => {
  toggleDisplay("insatisfecho", ["satisfecho", "normal"]);
});

document.getElementById("nutricion-icon").addEventListener("click", () => {
  toggleDisplay("Nutricion", ["medicina", "fisica"]);
});

document.getElementById("medicina-icon").addEventListener("click", () => {
  toggleDisplay("medicina", ["Nutricion", "fisica"]);
});

document.getElementById("fisica-icon").addEventListener("click", () => {
  toggleDisplay("fisica", ["Nutricion", "medicina"]);
});