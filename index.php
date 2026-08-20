<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Chamada NFC & Painel de Relatórios</title>
    <style>
      body {
        font-family: Arial, sans-serif;
        background-color: #f4f4f9;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 20px;
        margin: 0;
      }
      .container {
        background: #fff;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        text-align: center;
        width: 100%;
        max-width: 500px;
        margin-bottom: 20px;
        box-sizing: border-box;
      }
      button {
        background-color: #0056b3;
        color: white;
        border: none;
        padding: 12px 20px;
        font-size: 1rem;
        border-radius: 5px;
        cursor: pointer;
        margin-top: 10px;
        width: 100%;
      }
      button:disabled { background-color: #ccc; }
      #status {
        margin-top: 15px;
        font-weight: bold;
        padding: 10px;
        border-radius: 5px;
      }
      .sucesso { background-color: #d4edda; color: #155724; }
      .erro { background-color: #f8d7da; color: #721c24; }
      
      .form-group {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 15px;
        text-align: left;
      }
      input[type="date"] {
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 4px;
        width: 100%;
        box-sizing: border-box;
      }
      table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
      }
      th, td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
      }
      th { background-color: #0056b3; color: white; }
      .status-presente { color: green; font-weight: bold; }
      .status-ausente { color: red; font-weight: bold; }
    </style>
  </head>
  <body>

    <!-- MÓDULO 1: LEITURA NFC -->
    <div class="container">
      <h2>Controle de Presença</h2>
      <p>Aproxime o crachá do aluno do sensor NFC do celular.</p>
      <button id="btnScan">Iniciar Leitura NFC</button>
      <div id="status"></div>
    </div>

    <!-- MÓDULO 2: RELATÓRIO POR PERÍODO -->
    <div class="container">
      <h2>Relatório por Período</h2>
      <div class="form-group">
        <label for="dataInicio">Data Início:</label>
        <input type="date" id="dataInicio" />
        
        <label for="dataFim">Data Fim:</label>
        <input type="date" id="dataFim" />
      </div>
      <button id="btnRelatorio">Gerar Relatório</button>

      <table id="tabelaRelatorio" style="display: none;">
        <thead>
          <tr>
            <th>Aluno</th>
            <th>Presenças</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="corpoTabela"></tbody>
      </table>
    </div>

    <script>
      // LEITURA NFC
      const btnScan = document.getElementById("btnScan");
      const statusDiv = document.getElementById("status");

      btnScan.addEventListener("click", async () => {
        try {
          if (!("NDEFReader" in window)) {
            mostrarStatus("NFC não suportado neste navegador. Use o Chrome no Android com HTTPS.", "erro");
            return;
          }

          const ndef = new NDEFReader();
          await ndef.scan();
          mostrarStatus("Pronto! Aproxime a tag NFC...", "");
          btnScan.disabled = true;

          ndef.onreading = async (event) => {
            const uid = event.serialNumber;
            mostrarStatus(`Lendo tag: ${uid}...`, "");
            await registrarPresenca(uid);
          };

          ndef.onreadingerror = () => {
            mostrarStatus("Erro ao ler a tag NFC. Tente novamente.", "erro");
          };
        } catch (error) {
          mostrarStatus(`Erro: ${error}`, "erro");
        }
      });

      async function registrarPresenca(uid) {
        try {
          const formData = new FormData();
          formData.append('nfc_uid', uid);

          const response = await fetch("api_presenca.php", {
            method: "POST",
            body: formData
          });

          const data = await response.json();

          if (data.sucesso) {
            mostrarStatus(`Presença confirmada: ${data.aluno}`, "sucesso");
          } else {
            mostrarStatus(data.mensagem, "erro");
          }
        } catch (error) {
          mostrarStatus("Erro na comunicação com o servidor.", "erro");
        }
      }

      function mostrarStatus(mensagem, classe) {
        statusDiv.textContent = mensagem;
        statusDiv.className = classe;
      }

      // CONSULTA DE RELATÓRIO
      document.getElementById("btnRelatorio").addEventListener("click", async () => {
        const dataInicio = document.getElementById("dataInicio").value;
        const dataFim = document.getElementById("dataFim").value;

        if (!dataInicio || !dataFim) {
          alert("Por favor, selecione a data inicial e a data final.");
          return;
        }

        try {
          const response = await fetch(`api_relatorio.php?data_inicio=${dataInicio}&data_fim=${dataFim}`);
          const result = await response.json();

          if (result.sucesso) {
            const corpoTabela = document.getElementById("corpoTabela");
            corpoTabela.innerHTML = "";

            if (result.dados.length === 0) {
              alert("Nenhum registro encontrado.");
              return;
            }

            result.dados.forEach(row => {
              const tr = document.createElement("tr");
              const statusClasse = row.status === 'Presente' ? 'status-presente' : 'status-ausente';
              
              tr.innerHTML = `
                <td>${row.nome}</td>
                <td>${row.total_presencas}</td>
                <td class="${statusClasse}">${row.status}</td>
              `;
              corpoTabela.appendChild(tr);
            });

            document.getElementById("tabelaRelatorio").style.display = "table";
          } else {
            alert(result.mensagem);
          }
        } catch (error) {
          alert("Erro ao carregar os dados do relatório.");
        }
      });
    </script>
  </body>
</html>