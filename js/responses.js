document.addEventListener("DOMContentLoaded", () => {
  const apiUrl = "../php/get_responses.php";
  const results = document.getElementById("resultados");
  const experienceFilter = document.getElementById("experiencia-filter");
  const accessForm = document.getElementById("admin-access");
  const tokenInput = document.getElementById("admin-token");
  let selectedArea = "";
  let requestNumber = 0;
  let responseTable = null;

  tokenInput.value = sessionStorage.getItem("surveyAdminToken") || "";

  function getAnswerLabel(value) {
    if (value === 1 || value === "1") return "Sí";
    if (value === 0 || value === "0") return "No";
    return "Sin respuesta";
  }

  function getFormattedDate(value) {
    if (!value) return "Sin fecha registrada";
    const date = new Date(String(value).replace(" ", "T"));
    if (Number.isNaN(date.getTime())) return "Fecha inválida";
    return new Intl.DateTimeFormat("es-MX", {
      dateStyle: "medium",
      timeStyle: "medium"
    }).format(date);
  }

  function createCell(row, value, sortValue) {
    const cell = row.insertCell();
    cell.textContent = value == null ? "" : String(value);
    if (sortValue !== undefined) cell.dataset.order = sortValue;
    return cell;
  }

  function showMessage(message, isError = false) {
    results.replaceChildren();
    const paragraph = document.createElement("p");
    paragraph.textContent = message;
    if (isError) paragraph.className = "error-message";
    results.appendChild(paragraph);
  }

  async function loadResponses() {
    const currentRequest = ++requestNumber;
    if (responseTable) {
      responseTable.destroy();
      responseTable = null;
    }

    results.setAttribute("aria-busy", "true");
    showMessage("Cargando respuestas...");

    const filters = {};
    if (selectedArea) filters.area = selectedArea;
    if (experienceFilter.value) filters.experiencia = experienceFilter.value;
    const query = new URLSearchParams(filters).toString();
    const token = sessionStorage.getItem("surveyAdminToken") || "";
    const headers = { Accept: "application/json" };
    if (token) headers.Authorization = `Bearer ${token}`;

    try {
      const response = await fetch(query ? `${apiUrl}?${query}` : apiUrl, { headers });
      const payload = await response.json();
      if (currentRequest !== requestNumber) return;
      if (!response.ok || !payload.success) {
        if (response.status === 401) {
          showMessage("Acceso no autorizado. Ingresa el token administrativo.", true);
        } else {
          showMessage(payload.message || "No fue posible cargar las respuestas.", true);
        }
        return;
      }

      if (!Array.isArray(payload.data) || payload.data.length === 0) {
        showMessage("No se encontraron respuestas con los filtros aplicados.");
        return;
      }

      const summary = document.createElement("p");
      summary.textContent = `${payload.data.length} respuestas`;
      const table = document.createElement("table");
      table.id = "respuestas-table";
      table.className = "display";
      const headings = [
        "Fecha contestado",
        "Área de atención",
        "Experiencia",
        "Atención a tiempo",
        "Recomendación",
        "Entrenador personalizado",
        "Plataforma digital",
        "Comentarios"
      ];
      const head = table.createTHead().insertRow();
      headings.forEach((heading) => {
        const cell = document.createElement("th");
        cell.scope = "col";
        cell.textContent = heading;
        head.appendChild(cell);
      });

      const body = table.createTBody();
      payload.data.forEach((record) => {
        const row = body.insertRow();
        createCell(row, getFormattedDate(record.fecha), record.fecha || "");
        createCell(row, record.p1_area_atencion || "");
        createCell(row, record.p2_experiencia || "");
        createCell(row, getAnswerLabel(record.p3_puntualidad));
        createCell(row, getAnswerLabel(record.p4_recomendacion));
        createCell(row, getAnswerLabel(record.p5_entrenador));
        createCell(row, getAnswerLabel(record.p6_plataforma));
        createCell(row, record.comentarios || "");
      });

      results.replaceChildren(summary, table);
      responseTable = new DataTable(table, {
        pageLength: 10,
        order: [[0, "desc"]],
        lengthMenu: [5, 10, 25, 50, 100],
        scrollX: true,
        language: {
          emptyTable: "No hay respuestas disponibles",
          info: "Mostrando _START_ a _END_ de _TOTAL_ respuestas",
          infoEmpty: "Mostrando 0 respuestas",
          infoFiltered: "(filtradas de _MAX_ respuestas)",
          lengthMenu: "Mostrar _MENU_ respuestas",
          loadingRecords: "Cargando...",
          search: "Buscar:",
          zeroRecords: "No se encontraron coincidencias",
          paginate: { first: "Primera", last: "Última", next: "Siguiente", previous: "Anterior" }
        }
      });
    } catch (error) {
      if (currentRequest !== requestNumber) return;
      showMessage("No fue posible conectar con el servicio de respuestas.", true);
      console.error("Error al cargar respuestas:", error);
    } finally {
      if (currentRequest === requestNumber) results.setAttribute("aria-busy", "false");
    }
  }

  document.getElementById("todas").addEventListener("click", () => {
    selectedArea = "";
    loadResponses();
  });
  document.getElementById("nutri").addEventListener("click", () => {
    selectedArea = "nutricion";
    loadResponses();
  });
  document.getElementById("fisica").addEventListener("click", () => {
    selectedArea = "fisica";
    loadResponses();
  });
  document.getElementById("medica").addEventListener("click", () => {
    selectedArea = "medicina";
    loadResponses();
  });
  experienceFilter.addEventListener("change", loadResponses);

  accessForm.addEventListener("submit", (event) => {
    event.preventDefault();
    sessionStorage.setItem("surveyAdminToken", tokenInput.value.trim());
    loadResponses();
  });
  document.getElementById("clear-access").addEventListener("click", () => {
    sessionStorage.removeItem("surveyAdminToken");
    tokenInput.value = "";
    loadResponses();
  });

  loadResponses();
});